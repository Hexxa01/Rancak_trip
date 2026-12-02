<?php

use App\Models\MediaAsset;
use App\Models\User;
use App\Support\TravelerAccess;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use OTPHP\TOTP;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('rancak:mfa-super-admin {user : ID akun yang sudah diberi peran}', function () {
    $user = User::findOrFail($this->argument('user'));
    if (! $user->is_active || ! $user->email_verified_at || ! TravelerAccess::grants($user)->where('roles.code', 'SUPER_ADMIN')->exists()) {
        $this->error('Akun aktif dan terverifikasi harus memiliki peran Super Admin yang disetujui.');

        return 1;
    }

    $secret = strtoupper(trim((string) $this->secret('Masukkan rahasia Base32 yang sudah disiapkan pada autentikator', false)));
    if (! preg_match('/^[A-Z2-7]{32}$/D', $secret)) {
        $this->error('Rahasia harus berisi 32 karakter Base32.');

        return 1;
    }
    $code = trim((string) $this->secret('Masukkan kode enam angka dari autentikator', false));
    $now = now()->timestamp;
    if (! preg_match('/^[0-9]{6}$/D', $code) || ! TOTP::createFromSecret($secret)->verify($code, $now)) {
        $this->error('Kode tidak cocok dengan autentikator.');

        return 1;
    }
    DB::transaction(function () use ($user, $secret, $now) {
        $user->forceFill(['mfa_secret' => $secret, 'mfa_last_step' => intdiv($now, 30)])->save();
        TravelerAccess::revoke($user);
        TravelerAccess::audit($user, 'ADMIN_MFA_CONFIGURED');
    });
    $this->info('MFA disimpan dan sesi sebelumnya dicabut.');

    return 0;
})->purpose('Konfigurasi autentikator untuk Super Admin yang sudah disetujui');

Artisan::command('media:expire', function () {
    $count = 0;
    MediaAsset::where('status', 'uploading')->where('expires_at', '<', now())->eachById(function ($asset) use (&$count) {
        DB::transaction(function () use ($asset, &$count) {
            $item = MediaAsset::whereKey($asset->id)->where('status', 'uploading')->lockForUpdate()->first();
            if ($item) {
                $objects = Storage::disk(config('media.disk'));
                if ($objects->directoryExists('media/'.$item->id) && ! $objects->deleteDirectory('media/'.$item->id)) {
                    throw new RuntimeException('Pembersihan unggahan belum berhasil.');
                }$item->delete();
                $count++;
            }
        });
    }, 100);
    $disk = Storage::disk('local');
    foreach ($disk->directories('media-tmp') as $path) {
        if (Str::isUuid(basename($path)) && filemtime($disk->path($path)) < now()->subDay()->timestamp && ! $disk->deleteDirectory($path)) {
            throw new RuntimeException('Direktori kerja sementara belum dapat dibersihkan.');
        }
    }
    $this->info("Sesi sementara kedaluwarsa: $count");
});
Schedule::command('media:expire')->hourly();
