<?php

namespace App\Jobs;

use App\Models\MediaAsset;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;

class ProcessPartnerMedia implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 160;

    public function __construct(public string $assetId) {}

    private function run(array $args, float $seconds): string
    {
        $process = new Process(['prlimit', '--as=1610612736', '--fsize=134217728', '--cpu=120', '--', ...$args], null, ['OPENBLAS_NUM_THREADS' => '1']);
        $process->setTimeout($seconds);
        $process->mustRun();

        return $process->getOutput();
    }

    private function convert(MediaAsset $asset, string $directory): array
    {
        $original = $directory.'/original';
        $type = (new \finfo(FILEINFO_MIME_TYPE))->file($original);
        $mime = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'mp4' => 'video/mp4'];
        if ($type !== $mime[$asset->format] || filesize($original) !== $asset->bytes) {
            throw new \DomainException;
        }
        $demux = ['mp4' => 'mov', 'jpg' => 'jpeg_pipe', 'png' => 'png_pipe', 'webp' => 'webp_pipe'][$asset->format];
        $input = ['-protocol_whitelist', 'file', '-f', $demux, '-i', $original];
        $meta = json_decode($this->run(['ffprobe', '-v', 'error', '-show_entries', 'format=duration:stream=codec_type,codec_name,width,height', '-of', 'json', ...$input], config('media.probe_timeout', 8)), true, flags: JSON_THROW_ON_ERROR);
        $streams = collect($meta['streams'])->where('codec_type', 'video');
        $stream = $streams->first();
        $w = $stream['width'] ?? 0;
        $h = $stream['height'] ?? 0;
        $duration = (float) ($meta['format']['duration'] ?? 0);
        $video = $asset->format === 'mp4';
        if ($streams->count() !== 1 || ! $w || ! $h || $w > 8192 || $h > 8192 || $w * $h > 24000000) {
            throw new \DomainException;
        }
        if ($video && ($duration <= 0 || $duration > config('media.video_seconds') || $w * $h > 8294400 || ! in_array($stream['codec_name'], ['h264', 'hevc', 'mpeg4', 'av1', 'vp9'], true))) {
            throw new \DomainException;
        }
        $common = ['ffmpeg', '-nostdin', '-v', 'error', '-xerror', '-y', '-threads', '1', '-filter_threads', '1', ...$input, '-map', '0:v:0', '-map_metadata', '-1', '-map_chapters', '-1', '-threads', '1'];
        $this->run([...$common, '-frames:v', '1', '-vf', "scale='min(400,iw)':-2", '-q:v', '4', '-f', 'image2', $directory.'/thumb.jpg'], 15);
        if ($video) {
            $this->run([...$common, '-map', '0:a:0?', '-t', (string) config('media.video_seconds'), '-vf', "scale='min(1280,iw)':-2:force_divisible_by=2,format=yuv420p", '-c:v', 'libx264', '-preset', 'veryfast', '-crf', '24', '-c:a', 'aac', '-ac', '2', '-movflags', '+faststart', $directory.'/output.mp4'], 115);
        } else {
            $this->run([...$common, '-frames:v', '1', '-vf', "scale='min(1920,iw)':-2", '-q:v', '3', '-f', 'image2', $directory.'/output.jpg'], 15);
        }

        return ['width' => $w, 'height' => $h, 'duration' => $video ? $duration : null];
    }

    public function handle(): void
    {
        DB::transaction(function () {
            $asset = MediaAsset::lockForUpdate()->find($this->assetId);
            if (! $asset || $asset->status !== 'processing') {
                return;
            }
            $disk = Storage::disk(config('media.disk'));
            $work = Storage::disk('local');
            $tmp = 'media-tmp/'.Str::uuid();
            $work->makeDirectory($tmp);
            try {
                $sourceStream = $disk->readStream($asset->key('original'));
                if (! is_resource($sourceStream)) {
                    throw new \RuntimeException('Berkas sumber tidak tersedia.');
                }
                try {
                    $copied = $work->put($tmp.'/original', $sourceStream);
                } finally {
                    if (is_resource($sourceStream)) {
                        fclose($sourceStream);
                    }
                }
                if (! $copied) {
                    throw new \RuntimeException('Berkas sumber belum tersedia.');
                }
                $metadata = $this->convert($asset, $work->path($tmp));
                $source = $asset->format === 'mp4' ? '/output.mp4' : '/output.jpg';
                foreach (['thumbnail' => '/thumb.jpg', 'content' => $source] as $variant => $file) {
                    $stream = $work->readStream($tmp.$file);
                    try {
                        $stored = $disk->put($asset->key($variant), $stream, ['visibility' => 'private']);
                    } finally {
                        if (is_resource($stream)) {
                            fclose($stream);
                        }
                    }
                    if (! $stored) {
                        throw new \RuntimeException('Penyimpanan gagal.');
                    }
                }
                $asset->update($metadata + ['status' => 'ready', 'error' => null]);
                $this->notify($asset, 'media_siap');
            } catch (\DomainException|ProcessFailedException|ProcessTimedOutException $e) {
                $this->markFailed($asset);
            } finally {
                $work->deleteDirectory($tmp);
            }
        });
    }

    private function markFailed(MediaAsset $asset): void
    {
        $asset->update(['status' => 'failed', 'error' => 'Pemrosesan gagal. Periksa format, resolusi, durasi dan ukuran berkas.']);
        $this->notify($asset, 'media_gagal');
    }

    private function notify(MediaAsset $asset, string $event): void
    {
        $id = DB::table('partner_events')->insertGetId(['actor_id' => $asset->user_id, 'organization_id' => $asset->organization_id, 'destination_id' => $asset->destination_id, 'active_role' => $asset->editorial_entry_id ? 'SUPER_ADMIN' : ($asset->destination_id ? 'POKDARWIS' : 'UMKM'), 'action' => $event, 'details' => json_encode(['asset' => $asset->id, 'outcome' => $event === 'media_siap' ? 'success' : 'failed'])]);
        DB::table('partner_notifications')->insert(['user_id' => $asset->user_id, 'event_id' => $id, 'target_role' => $asset->editorial_entry_id ? 'SUPER_ADMIN' : null]);
    }

    public function failed(?\Throwable $e): void
    {
        DB::transaction(function () {
            $asset = MediaAsset::lockForUpdate()->find($this->assetId);
            if ($asset?->status === 'processing') {
                $this->markFailed($asset);
            }
        });
    }
}
