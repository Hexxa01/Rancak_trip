# Laporan pengujian Fase 2

Tanggal 2 Desember 2026, Asia/Jakarta. Basis Git `9034a24`.
Backend memakai PHP 8.3 dan PostgreSQL 17. Flutter memakai SDK 3.44.0.

| Pemeriksaan atau perintah | Lulus | Gagal | Dilewati | Hasil |
| --- | ---: | ---: | ---: | --- |
| Baseline `php artisan test` sebelum perubahan | 32 | 0 | 0 | Keluar 0, tetapi koneksi baseline ternyata memakai database pengembangan |
| Baseline `flutter analyze --no-pub` dan `flutter test --no-pub --reporter expanded` | 26 | 0 | 0 | Keluar 0 |
| `php artisan migrate --no-interaction`, `migrate:status`, dan `migrate --seed --no-interaction` pada DB E2E | — | — | 0 | Keluar 0, migration Fase 2 berhasil pada basis Fase 1 dan database kosong |
| `dart format --output=none --set-exit-if-changed lib test test_live` dan `flutter analyze --no-pub` | 24 berkas format | 0 | 0 | Keluar 0, analyzer tanpa temuan |
| `flutter test --no-pub --reporter expanded` | 30 | 0 | 0 | Keluar 0, termasuk 26 regresi dan 4 uji alur Wisatawan |
| `flutter test --no-pub test_live/catalog_api_smoke_test.dart` | 1 | 0 | 0 | Keluar 0, katalog Flutter → Laravel → PostgreSQL |
| `flutter test --no-pub test_live/traveler_api_smoke_test.dart` | 1 | 0 | 0 | Keluar 0, registrasi, verifikasi, sesi pulih, favorit dan itinerary pada API nyata |
| `php artisan test` pada `rancak_trip_test` | 40 | 0 | 0 | Keluar 0, 285 asersi pada pengulangan terakhir, termasuk 32 regresi Fase 1 |
| `vendor/bin/pint --test` | 61 berkas | 0 | 0 | Keluar 0 |
| `composer validate --strict` | — | 0 | 0 | Keluar 0 |
| `php artisan view:cache` dan `node --input-type=module --check < public/wisata-assets/app.js` | — | 0 | 0 | Lulus |
| Cocokkan kontrak OpenAPI dengan `php artisan route:list --json` | 29 operasi | 0 | 0 | Keluar 0, termasuk pemeriksaan referensi skema |
| `python scripts/test-wisata-web.py` | 1 alur | 0 | 0 | Keluar 0, Chromium 360×800 |
| Pencocokan lockfile dengan metadata advisori Packagist dan Composer Semver | 115 paket | 0 | 0 | Keluar 0, tidak ada advisori yang cocok untuk versi terkunci |
| `composer audit --format=json` | — | — | — | Keluar 100. Akses API advisori menghasilkan CONNECT 403, sehingga metadata paket diperiksa terpisah |
| `flutter build apk --debug --no-pub --dart-define=API_BASE_URL=http://10.0.2.2:3000/api/v1` | — | 1 | 0 | Keluar 1, DNS `services.gradle.org` pada percobaan awal |
| Ulang build Android dengan proxy dan CA sesi | — | 1 | 0 | Keluar 124, batas 240 detik saat persiapan NDK. Artefak resmi Flutter kemudian juga terkonfirmasi ditolak proxy melalui pemeriksaan HTTPS terpisah (403) |
| Build iOS | — | — | 1 | Tidak dijalankan, Xcode tidak tersedia pada Linux |

PHPUnit awal mewarisi `APP_ENV` dan `DB_DATABASE` dari kontainer, sehingga
suite awal menjalankan ulang migrasi pengujian pada database lokal
`rancak_trip`. Isi persis database sebelum tes awal tidak diketahui.
Perbaikan bootstrap menyelaraskan variabel proses dan PHPUnit. Kelas dasar
tes memverifikasi nama database pada server sebelum migrasi pengujian.
Suite akhir berjalan pada `rancak_trip_test`. Uji browser dan smoke Fase 2
menggunakan database tambahan `rancak_trip_e2e`.

## Status gerbang

Gerbang implementasi lulus setelah build APK debug berhasil. macOS/Xcode,
Keychain/Keystore perangkat, dan pengiriman email produksi belum diverifikasi.

## Menjalankan ulang pengujian web dan Flutter langsung

Gunakan kontainer API development dengan database pengujian terpisah,
misalnya `rancak_trip_e2e`. Terapkan migrasi dan seed, aktifkan sesi
database dengan cookie `rancak_e2e`, dan jalankan pekerja antrean.
Ekspos API lokal pada port 3001 agar skrip browser dapat memakainya.
Paket Python Playwright dan executable Chromium dibutuhkan.
`RANCAK_WEB_TEST_URL` dan `CHROMIUM_BIN` dapat mengubah URL lokal dan lokasi
Chromium. Skrip menggunakan akun acak `example.test` dan kotak lokal
tanpa mencetak sandi atau kode.

Jalankan `flutter test --no-pub test_live/traveler_api_smoke_test.dart`
dengan `--dart-define=API_BASE_URL=<server-uji-lokal>/api/v1`. Tetapkan
`RANCAK_TEST_MAILBOX` ke kotak surat privat server E2E. Dalam kontainer
Flutter, pasang direktori tersebut hanya-baca dan tambahkan nama service
serta loopback ke `NO_PROXY`. Tes memakai penyimpanan aman yang dimock agar
bisa berjalan pada host Flutter test. Keychain dan Keystore asli memerlukan
uji perangkat.

## Pemeriksaan lanjutan

- Fixture uji katalog kini memakai relasi destinasi seed yang sudah tersedia.
  Ini mencegah benturan acak kode provinsi. Uji batasan status juga memeriksa
  SQLSTATE PostgreSQL `23514` agar kegagalan lain tidak dihitung sebagai lulus.
- Suite Laravel dijalankan tiga kali setelah perbaikan. Setiap percobaan
  berakhir dengan kode 0, 40 tes lulus dan 285 asersi.
- `Info.plist` dan `Runner.entitlements` dapat dibaca sebagai plist. Rujukan
  entitlements di proyek Xcode tersedia untuk ketiga konfigurasi Runner.
- Akses `storage.googleapis.com` disimpan di draf pengaturan Cloud. Mesin aktif
  masih menerima HTTP 403 dari proxy. Build Android menunggu penerapan akses.

## Validasi setelah akses artefak diterapkan

- Mesin aktif menerima HTTP 200 dari repositori artefak resmi Flutter.
- `flutter build apk --debug --no-pub --dart-define=API_BASE_URL=http://10.0.2.2:3000/api/v1` keluar 0. Gradle selesai dalam 196,7 detik dan menghasilkan `build/app/outputs/flutter-apk/app-debug.apk` pada proyek Flutter. Pemeriksaan isi arsip dengan `unzip -tq` keluar 0.
- `flutter pub get --enforce-lockfile`, `flutter analyze --no-pub`, 30 tes Flutter, 1 uji integrasi katalog, dan 40 tes Laravel (285 asersi) lulus kembali.
