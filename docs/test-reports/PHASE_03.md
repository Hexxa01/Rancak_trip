# Hasil pengujian Fase 3

Tanggal 2 Desember 2026 (WIB). Basis implementasi adalah commit Fase 2 `9b4246a` pada branch `work`. Backend menggunakan Laravel dan PostgreSQL. Kedua klien diuji terhadap API yang sama. PHPUnit dibatasi ke `rancak_trip_test`. Uji browser dan integrasi Flutter yang menulis data memakai `rancak_trip_e2e`.

| Pemeriksaan / perintah | Kode keluar | Lulus | Gagal | Dilewati | Hasil |
| --- | ---: | ---: | ---: | ---: | --- |
| Baseline `php artisan test` | 0 | 40 | 0 | 0 | 285 asersi sebelum implementasi |
| Baseline `flutter analyze --no-pub` dan `flutter test --no-pub --reporter expanded` | 0 | 30 | 0 | 0 | Regresi awal |
| `php artisan test` | 0 | 44 | 0 | 0 | 383 asersi, termasuk publikasi, moderasi, rollback transaksi dan isolasi |
| `vendor/bin/pint --test` | 0 | — | — | — | 69 berkas |
| `composer validate --strict` dan `php artisan view:cache` | 0 | — | — | — | Dependensi dan kompilasi Blade |
| `node --input-type=module --check < services/api/public/wisata-assets/app.js` dan `node --check services/api/public/wisata-assets/map.js` | 0 | — | — | — | Sintaks JavaScript |
| `php artisan route:list --json` dan pencocokan OpenAPI | 0 | 52 operasi | 0 | 0 | Metode dan rute terdaftar, referensi skema ditemukan |
| `php artisan migrate --no-interaction` dan `sh scripts/test-migrasi-pokdarwis.sh` | 0 | 1 skenario | 0 | 0 | Dua migration maju mempertahankan isi Fase 2 pada PostgreSQL terisolasi |
| `python scripts/test-wisata-web.py` | 0 | 1 alur | 0 | 0 | Chromium 360 × 800, akun, favorit, itinerary, aktivasi Pokdarwis, publikasi dan perubahan status |
| `dart format --output=none --set-exit-if-changed lib test test_live` dan `flutter analyze --no-pub` | 0 | — | — | — | Format dan analisis statis |
| `flutter test --no-pub --reporter expanded` | 0 | 31 | 0 | 0 | Unit dan widget, termasuk alur pendaftaran dari profil |
| `flutter test --no-pub test_live/catalog_api_smoke_test.dart` | 0 | 1 | 0 | 0 | Katalog melalui Dio dan PostgreSQL |
| `flutter test --no-pub test_live/traveler_api_smoke_test.dart` | 0 | 1 | 0 | 0 | Sesi, perjalanan, onboarding, publikasi, revisi koordinat dan arsip di API nyata |
| `flutter build apk --debug --no-pub --dart-define=API_BASE_URL=http://10.0.2.2:3000/api/v1` | 0 | 1 build | 0 | 0 | Bukti build untuk emulator Android |
| Peta interaktif dengan Maps JavaScript API Google | — | — | — | 1 | BLOCKED. Kunci web belum dikonfigurasi. Alur koordinat tanpa kunci diuji melalui situs |
| Build iOS dan uji perangkat fisik | — | — | — | — | Belum dijalankan. Lingkungan Linux tanpa Xcode atau perangkat tersambung |

## Pemeriksaan perilaku

- Pendaftaran valid membuat organisasi, membership, peran, audit dan notifikasi. Pengulangan mengembalikan organisasi yang sama. Kegagalan setelah insert memutar balik transaksi. Akun tanpa verifikasi, permintaan role administratif, pemilihan peran ilegal dan membership yang dinonaktifkan ditolak.
- Pengguna di wilayah lain tidak dapat membuka, mengubah atau mengatur status destinasi organisasi pengelola. Pengujian MFA Fase 2 dan tindakan moderasi Fase 3 berjalan dalam suite yang sama.
- Draf dan perubahan koordinat tetap privat sampai pemilik menerbitkannya. Nomor versi yang basi menghasilkan 409. Perubahan status operasional tidak tertimpa saat penerbitan.
- Konten yang disembunyikan menghilang dari detail publik, peta dan daftar favorit. Itinerary menyamarkan snapshot konten tersembunyi. Arsip, penerbitan ulang, dan pemulihan organisasi tidak dapat menghapus pembatasan individual. Setelah pemulihan dan penerbitan ulang, favorit lama tetap terhubung ke ID yang sama.
- Database uji migrasi merepresentasikan tiga destinasi terbit, satu draf, satu pengajuan lama, akun nonaktif, grant tertunda, favorit dan itinerary. Pemeriksaan SQL memastikan kelima snapshot, status asal dan relasi tersimpan.
- Pada percobaan awal build Android, penyiapan NDK dan resolusi proksi gagal. Percobaan dengan konfigurasi proksi Cloud dan SDK yang sesuai menghasilkan APK. Temuan awal analyzer dan pemilih wilayah pada tes browser diperbaiki sebelum pengulangan akhir.

## Batas hasil

Mode koordinat manual dan tautan eksternal merupakan konfigurasi yang ditetapkan pengguna ketika kunci Google Maps belum tersedia. Pengujian tersebut tidak membuktikan autentikasi, kuota, rendering tile, atau pemilihan pin pada layanan Google yang aktif. Pengujian tidak mengaktifkan billing, mengirim email produksi, menjalankan deployment, ataupun menggunakan data pengguna produksi.
