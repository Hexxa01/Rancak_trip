<?php

use App\Models\User;
use App\Support\TravelerAccess;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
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
