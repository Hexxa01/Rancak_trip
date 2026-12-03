<?php

namespace App\Http\Controllers\Api\V1;

use App\Jobs\ProcessPartnerMedia;
use App\Models\BusinessEntry;
use App\Models\Destination;
use App\Models\EditorialEntry;
use App\Models\MediaAsset;
use App\Support\MediaGallery;
use App\Support\PartnerEvents;
use App\Support\TravelerAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MediaController
{
    private function parent(Request $r, ?int $org, string $target, int $id): array
    {
        if ($target === 'editorial') {
            abort_unless(TravelerAccess::role($r) === 'SUPER_ADMIN', 403);
            EditorialEntry::lockForUpdate()->findOrFail($id);

            return ['organization_id' => null, 'editorial_entry_id' => $id];
        }
        $dest = $target === 'destinations';
        OrganizationController::authorized($r, $org, $dest ? 'POKDARWIS' : 'UMKM');
        ($dest ? Destination::query() : BusinessEntry::query())->where('organization_id', $org)->findOrFail($id);

        return [$dest ? 'destination_id' : 'business_entry_id' => $id, 'organization_id' => $org];
    }

    public function index(Request $r, int $organization, string $target, int $id)
    {
        return MediaAsset::where($this->parent($r, $organization, $target, $id))->orderByDesc('created_at')->paginate(100);
    }

    public function editorialIndex(Request $r, int $id)
    {
        return MediaAsset::where($this->parent($r, null, 'editorial', $id))->orderByDesc('created_at')->paginate(100);
    }

    public function editorialStart(Request $r, int $id)
    {
        return $this->start($r, null, 'editorial', $id);
    }

    public function start(Request $r, ?int $organization, string $target, int $id)
    {
        $v = $r->validate(['storage_key' => 'prohibited', 'organization_id' => 'prohibited', 'user_id' => 'prohibited', 'request_id' => 'required|uuid', 'format' => 'required|in:jpg,jpeg,png,webp,mp4', 'bytes' => 'required|integer|min:1']);
        $format = $v['format'] === 'jpeg' ? 'jpg' : $v['format'];
        abort_if($v['bytes'] > config($format === 'mp4' ? 'media.video_bytes' : 'media.image_bytes'), 422);

        return DB::transaction(function () use ($r, $organization, $target, $id, $v, $format) {
            $parent = $this->parent($r, $organization, $target, $id);
            $existing = MediaAsset::withTrashed()->where(['user_id' => $r->user()->id, 'request_id' => $v['request_id']])->first();
            if ($existing) {
                abort_unless(! $existing->trashed() && $existing->format === $format && $existing->bytes == (int) $v['bytes'] && MediaAsset::where($parent)->whereKey($existing->id)->exists(), 409);

                return ['data' => $existing];
            }
            $assets = MediaAsset::withTrashed()->where('organization_id', $organization)->when($organization === null, fn ($q) => $q->where('editorial_entry_id', $id))->where(fn ($q) => $q->whereNull('deleted_at')->orWhere('status', '!=', 'uploading'));
            abort_if($assets->count() >= config('media.max_assets') || $assets->sum('bytes') + $v['bytes'] > config('media.quota_bytes'), 422, 'Kuota media organisasi tercapai.');
            $asset = MediaAsset::create($parent + ['id' => (string) Str::uuid(), 'user_id' => $r->user()->id, 'request_id' => $v['request_id'], 'format' => $format, 'bytes' => $v['bytes'], 'expires_at' => now()->addMinutes(30), 'status' => 'uploading']);
            PartnerEvents::record($r, $organization, 'unggah_dimulai', details: ['asset' => $asset->id]);

            return response()->json(['data' => $asset], 201);
        });
    }

    private function owned(Request $r, string $asset): MediaAsset
    {
        $item = MediaAsset::findOrFail($asset);
        if ($item->editorial_entry_id) {
            abort_unless(TravelerAccess::role($r) === 'SUPER_ADMIN', 403);
        } else {
            OrganizationController::authorized($r, $item->organization_id, $item->destination_id ? 'POKDARWIS' : 'UMKM');
        }

        return MediaAsset::lockForUpdate()->findOrFail($asset);
    }

    public function upload(Request $r, string $asset)
    {
        return DB::transaction(function () use ($r, $asset) {
            $item = $this->owned($r, $asset);
            if ($item->status !== 'uploading') {
                return ['data' => $item];
            }
            abort_if($item->expires_at->isPast(), 410);
            $r->validate(['file' => 'required|file']);
            $file = $r->file('file');
            $ext = strtolower($file->getClientOriginalExtension());
            $ext = $ext === 'jpeg' ? 'jpg' : $ext;
            $mime = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'mp4' => 'video/mp4'][$item->format];
            abort_unless(in_array($file->getClientMimeType(), ['application/octet-stream', $mime], true), 422);
            abort_unless($file->isValid() && $file->getSize() === $item->bytes && $ext === $item->format, 422);
            abort_unless(Storage::disk(config('media.disk'))->putFileAs('media/'.$item->id, $file, 'original', ['visibility' => 'private']), 503);
            $this->enqueue($item);
            PartnerEvents::record($r, $item->organization_id, 'unggah_difinalisasi', $item->destination_id, ['asset' => $asset]);

            return response()->json(['data' => $item], 202);
        });
    }

    private function enqueue(MediaAsset $item): void
    {
        $item->update(['status' => 'processing', 'attempts' => $item->attempts + 1, 'error' => null]);
        // Database queue and asset are committed on the same PostgreSQL connection.
        ProcessPartnerMedia::dispatch($item->id)->onConnection('database')->onQueue('media')->beforeCommit();
    }

    public function action(Request $r, string $asset, string $action)
    {
        return DB::transaction(function () use ($r, $asset, $action) {
            $item = $this->owned($r, $asset);
            if ($action === 'retry') {
                abort_unless($item->status === 'failed' && $item->attempts < 3 && ! $item->moderation_reason, 409);
                $this->enqueue($item);
            } else {
                abort_if(MediaGallery::visible($item), 409, 'Terbitkan perubahan galeri sebelum menghapus media.');
                $item->delete();
            }
            PartnerEvents::record($r, $item->organization_id, 'media.'.$action, details: ['asset' => $asset]);

            return ['data' => $item];
        });
    }

    public function status(Request $r, string $asset)
    {
        return ['data' => $this->owned($r, $asset)];
    }

    public function preview(Request $r, string $asset, string $variant)
    {
        $item = $this->owned($r, $asset);
        abort_unless($item->status === 'ready', 404);

        return $this->file($item, $variant);
    }

    public function adminPreview(string $asset, string $variant)
    {
        return $this->file(MediaAsset::where('status', 'ready')->findOrFail($asset), $variant);
    }

    public function deliver(string $asset, string $variant)
    {
        $item = MediaAsset::findOrFail($asset);
        abort_unless(MediaGallery::visible($item), 404);

        return $this->file($item, $variant);
    }

    private function file(MediaAsset $item, string $variant)
    {
        $type = $variant === 'content' && $item->format === 'mp4' ? 'video/mp4' : 'image/jpeg';
        $disk = Storage::disk(config('media.disk'));
        $key = $item->key($variant);
        $headers = ['Content-Type' => $type, 'Cache-Control' => 'no-store, private', 'X-Content-Type-Options' => 'nosniff', 'Content-Security-Policy' => "default-src 'none'"];
        abort_unless($disk->exists($key), 404);
        if (config('media.disk') === 'local') {
            return response()->file($disk->path($key), $headers)->setPrivate();
        }
        // Salinan sementara privat mendukung permintaan Range tanpa membuka alamat penyimpanan.
        $temp = tempnam(sys_get_temp_dir(), 'rancak-media-');
        try {
            $stream = $disk->readStream($key);
            try {
                if (! is_resource($stream) || file_put_contents($temp, $stream) !== $disk->size($key)) {
                    throw new \RuntimeException('Pembacaan media tidak lengkap.');
                }
            } finally {
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }

            return response()->file($temp, $headers)->setPrivate()->deleteFileAfterSend(true);
        } catch (\Throwable $error) {
            if (is_file($temp)) {
                unlink($temp);
            }
            throw $error;
        }
    }
}
