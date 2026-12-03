# Bukti pengujian Fase 6

Tanggal 3 Desember 2026 WIB. Backend Laravel dengan PHP 8.3, PostgreSQL 17, Chromium, FFmpeg dan Flutter 3.44 pada Linux cloud. Baseline dari commit Fase 5 mencatat 59 tes backend dengan 845 asersi, 36 tes unit/widget dan dua pengujian Flutter HTTP. Skenario browser lama sempat gagal pada popup koordinat dan ketika permintaan dari host bersama menyentuh batas 429. Pengulangan terpisah lulus dengan batas server dan asersi tetap aktif.

| Perintah atau rangkaian | Lulus | Gagal | Dilewati | Terblokir | Kode keluar akhir |
|---|---:|---:|---:|---:|---:|
| php artisan test | 61 tes, 851 asersi | 0 | 0 | 0 | 0 |
| composer validate --strict dan vendor/bin/pint --test pada berkas PHP yang berubah | 2 pemeriksaan | 0 | 0 | 0 | 0 |
| composer audit --locked --format=json langsung | 0 | 0 | 0 | 1 endpoint mengembalikan 403 | 100 |
| Pemeriksaan metadata advisori per paket, termasuk dependensi dev | 120 Composer dan 95 Pub | 0 kecocokan setelah patch | 0 | 0 | 0 |
| RANCAK_COMPOSE=… sh scripts/test-migrasi-pokdarwis.sh | 1 migrasi dan rekonsiliasi data lama | 0 | 0 | 0 | 0 |
| psql -v ON_ERROR_STOP=1 -f scripts/periksa-integritas.sql pada E2E | 10 pemeriksaan, 0 anomali | 0 | 0 | 0 | 0 |
| bash scripts/test-pemulihan.sh | 1 drill DB dan media privat lokal | 0 | 0 | 0 | 0 |
| Gitleaks 8.24.3 pada riwayat lokal dan salinan indeks Git | 2 pemindaian, 0 temuan | 0 | 0 | 0 | 0 |
| bash scripts/test-konkurensi.sh | 2 proses pada 1 favorit, 1 baris serta 1 peristiwa | 0 | 0 | 0 | 0 |
| python scripts/test-wisata-web.py | 1 perjalanan tamu, wisatawan, Pokdarwis dan UMKM | 0 | 0 | 0 | 0 |
| python scripts/test-ekosistem-web.py | 1 perjalanan tiga akun, MFA, moderasi, CMS dan pengaduan | 0 | 0 | 0 | 0 |
| python scripts/test-kesiapan-situs.py | 4 viewport, fokus, keyboard dan pemulihan offline | 0 | 0 | 0 | 0 |
| axe-core 4.10.3 pada beranda, eksplorasi dan masuk | 3 halaman | 0 pelanggaran terdeteksi | 0 | 0 | 0 |
| node --input-type=module --check untuk app.js dan cache view Laravel | 2 pemeriksaan | 0 | 0 | 0 | 0 |
| docker build -t rancak-api:phase6 services/api dengan CA lokal melalui secret | 1 citra lingkungan | 0 | 0 | 0 | 0 |
| composer install --no-dev --optimize-autoloader; php artisan config:cache, route:cache, view:cache; HTTP GET pada hasil build | 1 instalasi terisolasi dan smoke HTML, JS, health | 0 | 0 | 0 | 0 |
| dart format --output=none --set-exit-if-changed lib test test_live; flutter analyze --no-pub | 2 pemeriksaan | 0 | 0 | 0 | 0 |
| flutter test --no-pub --reporter expanded | 37 unit/widget | 0 | 0 | 0 | 0 |
| flutter test --no-pub test_live/catalog_api_smoke_test.dart dan test_live/traveler_api_smoke_test.dart dengan API_BASE_URL | 2 tes HTTP aktual | 0 | 0 | 0 | 0 |
| flutter build apk --debug, apk --release, appbundle --release (semua --no-pub dan API_BASE_URL eksplisit) | 3 build | 0 | 0 | 0 | 0 |
| adb devices -l | 0 perangkat | 0 | 0 | 1 pengujian perangkat | 0 untuk inventaris adb |
| Build iOS dan uji di perangkat/simulator | 0 | 0 | 0 | 1 platform | — |

Pengujian regresi meliputi akses tamu, sesi, kepemilikan, publikasi mandiri, media, status operasional, favorit, itinerary, ulasan, moderasi, analitik dan notifikasi. Tes seed awal mendeteksi ekspektasi historis delapan peran; pemeriksaan akhir mencocokkan keempat kode aktif secara persis. Dampak kepada data lama dibatasi karena seed hanya menambah atau memperbarui referensi aktif. Dua regresi tambahan menguji ID korelasi server dan tidak adanya kueri galeri kosong.

Perintah PHP dijalankan melalui Compose pada service api. Skrip lokal menerima RANCAK_COMPOSE untuk wrapper lingkungan. Pada uji Flutter, host API katalog adalah api:8000 dan server wisatawan rancak-fase2-web:8000. Android mula-mula gagal mengunduh dependensi release karena truststore JVM lokal hanya berisi satu sertifikat; build final memakai CA sistem serta CA lingkungan tanpa mematikan verifikasi TLS.

Lihat [hasil benchmark](../performance/BENCHMARK_REPORT.md), [bukti aksesibilitas](../accessibility/ACCESSIBILITY_REPORT.md), [pemulihan](../recovery/BACKUP_RESTORE_REPORT.md), [ukuran, checksum dan signing Android](../release/ANDROID_BUILD_GUIDE.md), dan [matriks modul](../qa/MODULE_COMPLETION_MATRIX.md).

Verifikasi penutup pada 4 Desember 2026 WIB mengulang format Dart, analisis Flutter, seluruh 37 tes unit/widget serta kedua tes HTTP. Rangkaian berakhir dengan kode 0.
