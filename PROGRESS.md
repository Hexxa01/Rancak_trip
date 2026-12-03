# Progres implementasi Rancak Trip

Tanggal laporan: 16 November 2026 (Asia/Jakarta). Paket v3 dan instruksi langsung
pengguna menjadi acuan final; referensi v2.2 tidak mengganti keputusan terbaru.

## Fase 1 — IMPLEMENTED / PARTIAL pada validasi platform

**Source fondasi sudah dibuat dan API berjalan.** Belum dinyatakan siap rilis atau
selesai build native: Android terblokir akses artifact; iOS belum diuji di Mac.
Berhenti di fase 1 untuk review pengguna.

| Deliverable | Status | Implementasi / bukti |
|---|---|---|
| Monorepo Flutter Android+iOS + Laravel REST | DONE | `apps/mobile`, `services/api`; scaffold platform nyata |
| PostgreSQL lokal + test DB terpisah | DONE | Compose PostgreSQL 17.12; `rancak_trip`, `rancak_trip_test` |
| Migrasi awal dan relationship/factories | DONE | user, role/scope, provinsi/wilayah, organisasi/membership, destinasi, kategori, fasilitas, jam buka |
| Seed deterministik DEMO | DONE | 3 published, 1 draft, 1 pending; 8 role; tidak ada akun/password aplikasi seed |
| Master seluruh Sumatera Barat | PARTIAL | 19 wilayah (12 kabupaten + 7 kota), kode BPS; snapshot sekunder 2018. `TODO_VERIFY_REGION_DATA` pada `docs/REGION_DATA.md` sebelum rilis |
| API v1 public + DB health | DONE | health, regions, categories, facilities, list/filter/pagination/detail; `contracts/openapi.json` |
| Published-only / Maps approval boundary | DONE | draft/pending 404, whitelist resource, Maps pending/unsafe null; media kosong sampai fase 4 |
| Flutter guest Home/Explore/Detail | DONE | pencarian/filter wilayah/kategori/status, paginasi, status manual+waktu, jam/fasilitas, tombol Maps conditional |
| Loading/empty/error/retry, tema Indonesia | DONE | Riverpod, Dio, go_router, Material 3, widget test termasuk 360dp |
| Dashboard mobile semua role | DONE sebagai SHELL | Wisatawan, Pokdarwis, UMKM, Pemandu, CS, Admin Wilayah, Super Admin, Auditor; pratinjau debug berlabel; guest dashboard asli ditolak |
| RBAC/auth/review/mutasi/audit operasional | NOT STARTED sesuai fase | Tidak ada endpoint mutasi/privat fase 1. Foundation assignment bukan klaim RBAC produksi. Fase 2/3/5 |
| Build APK Android debug | BLOCKED | Gradle/NDK tersedia; Flutter engine artifacts `storage.googleapis.com` mendapat HTTP 403. Tidak ada APK sukses |
| Smoke Android emulator/perangkat | BLOCKED | Belum ada APK; `adb devices` tidak mendeteksi perangkat tersambung |
| Build/test iOS | BLOCKED di Linux | Direktori/config iOS tersedia; memerlukan macOS/Xcode; tidak dijalankan |
| Panduan run + daftar file + evidence | DONE | `README_RUN.md`, `CHANGED_FILES.md`, `docs/evidence/` |

## Hasil perintah yang benar-benar dijalankan

Toolchain sesi: PHP **8.3.36**, Laravel **12.72.0**, PostgreSQL **17.12**,
Flutter **3.44.0**, Dart **3.12.0**, melalui container. PHP Composer bootstrap
awalnya 8.5; pengujian akhir memakai image PHP 8.3 seperti target lockfile.

- `docker build --secret id=cloud_ca,src=/etc/ssl/certs/ca-certificates.crt -t rancak-api:phase1 services/api`: **exit 0**. Apt signature dan TLS tetap aktif; CA mount tidak disimpan di layer image.
- `composer install --prefer-source --no-interaction` pada working directory API dengan CA read-only: **exit 0**; lockfile terpasang. `--prefer-dist` awal ditolak karena `api.github.com` belum diizinkan; tidak menonaktifkan TLS.
- `php artisan migrate --seed`: **exit 0**, 4 migration berhasil. Dijalankan ulang: **Nothing to migrate**, seed tetap konsisten. `migrate:fresh` nonlokal tidak dijalankan.
- `php artisan test`: **32 passed (152 assertions)**, exit 0, PostgreSQL nyata. Bukti `docs/evidence/api-tests.txt`.
- `vendor/bin/pint --test`: **PASS, 47 files**, exit 0. `composer validate --strict`: **composer.json is valid**, exit 0.
- `flutter pub get --enforce-lockfile`: **exit 0**.
- `flutter analyze`: **No issues found**, exit 0.
- `flutter test --reporter expanded`: **23 passed**, exit 0 (5 unit + 18 widget, termasuk semua shell role dan layar 360dp).
- `dart format --output=none --set-exit-if-changed lib test test_live`: **15 files, 0 changed**, exit 0.
- `flutter test test_live/catalog_api_smoke_test.dart --dart-define=API_BASE_URL=http://api:8000/api/v1 --reporter expanded`: **1 passed**, exit 0. Repository Dio nyata membaca regions, categories, list/detail/jam dan filter gabungan melalui Laravel/PostgreSQL. Alias `api` lokal ditambahkan ke NO_PROXY proses test; bukan bypass akses eksternal.
- Health HTTP: `{"data":{"status":"ok","database":"ok","service":"rancak-trip-api","api_version":"v1"}}`. API dan PostgreSQL masih berjalan lokal via Compose.
- **8 respons HTTP nyata** (200/404/422) cocok dengan response schema OpenAPI menggunakan Python jsonschema. Ini bukan klaim full OpenAPI linter. Bukti `openapi-response-check.txt`.
- Replay lengkap calon `install_script`: **exit 0**, menggunakan checkout/dependensi/data yang sudah ada, tidak mereset APP_KEY atau password.
- `flutter build apk --debug --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1`: **exit 1**. Percobaan awal DNS Java/proxy gagal; setelah proxy dan trust Java diperbaiki, Gradle+NDK berhasil didapat, lalu artifact Flutter diblokir 403. Bukti `docs/evidence/android-build.txt`.
- iOS build/test, Android smoke perangkat: **UNRUN/BLOCKED**, bukan lulus.

Kegagalan awal analyze/widget test telah diperbaiki: benturan nama Category,
aturan lint, sinkronisasi scroll dan pemilihan scrollable test. HTTP startup juga
diperbaiki dengan `serve --no-reload` agar environment Compose diteruskan ke PHP.
Hasil di atas berasal dari run akhir setelah koreksi, bukan asumsi.

## Konfigurasi lingkungan yang disimpan

Draft environment: **status saved**, `requires_publish=true`:
- `install_script`: setup API + PostgreSQL, dependency Flutter, mempertahankan secret
  lokal dan checkout yang sudah ada; sudah diuji replay.
- `start_skill`: startup service, tool container, readiness HTTP, test command,
  batas fase dan batas platform; proses harus restart pada tugas berikutnya.
- Allowlist custom ditambah `api.github.com` (Composer dist) dan
  `storage.googleapis.com` (Flutter artifacts). Preset package managers dipertahankan.

**Draft belum diterapkan/dipublikasikan.** Review dan simpan perubahan di environment
settings, lalu publish lingkungan melalui UI. Penambahan domain belum membuktikan
build Android berhasil; ulangi build setelah perubahan akses benar-benar diterapkan.
Tidak ada deploy, pengiriman pesan, atau API berbayar. Tidak ada nilai secret dalam
repo; `.env`, vendor, build, cache dan local.properties diabaikan Git.

## Pekerjaan tertunda / batas review

1. Terapkan akses `storage.googleapis.com`, ulangi build Android, lalu uji pada
   emulator/perangkat. Jangan mengklaim APK siap sebelum perintah benar-benar lulus.
2. Build/run iOS di Mac/Xcode; signing dan kesiapan store masih fase rilis.
3. Verifikasi master wilayah dengan sumber resmi terkini sebelum data produksi.
4. Review fase 1 menggunakan command di `README_RUN.md`. CRUD input Admin, login,
   role switching, scoped authorization, status update+history+audit, approval dan
   media tidak dipaksakan masuk fase ini; implementasi mengikuti fase berikutnya.

## Tahap UI/UX — sistem desain dan standar tampilan

Tanggal validasi: 2 Desember 2026 (Asia/Jakarta).

- **DONE** — Audit seluruh tampilan Flutter Fase 1. Tema Material 3 Modern Minangkabau Tourism, token warna dan tata letak, serta Plus Jakarta Sans lokal diterapkan pada Beranda, Jelajah, Detail, pesan sistem, dan pratinjau delapan dashboard.
- **DONE** — Tombol, pencarian, pilihan filter, kartu destinasi, status manual, dan panel memuat/gagal/kosong memakai komponen bersama. Rute, pembatasan akses, dan operasi katalog tetap mengikuti Fase 1.
- **DONE** — [Dokumentasi sistem desain](docs/UI_UX_DESIGN_SYSTEM.md) mencatat audit, pola responsif, struktur navigasi delapan peran, dan rancangan layar Fase 2–6.
- **DONE** — `flutter analyze` bersih. `flutter test --reporter expanded` lulus 26 tes, termasuk tiga skenario ukuran layar dengan skala teks 1,6×. Uji katalog Flutter melalui Laravel dan PostgreSQL lulus 1 tes. Regresi backend lulus 32 tes (152 asersi).
- **PARTIAL** — Validasi platform. Tata letak diperiksa dengan pengujian widget pada beberapa ukuran layar dan teks diperbesar. Pemeriksaan langsung pada perangkat Android dan iOS belum dijalankan.

## Fase 2 — gerbang implementasi PASS

- **DONE lokal** — Auth Laravel Sanctum untuk Flutter, sesi cookie dan CSRF untuk situs Wisatawan, verifikasi email, reset sandi, pembaruan sesi, peran aktif, MFA Super Admin dan audit.
- **DONE lokal** — Favorit privat, itinerary multi-hari dengan urutan, peringatan konflik, estimasi biaya informatif dan salin teks, serta rekomendasi destinasi terbit.
- **DONE lokal** — Migration Fase 2 berjalan pada PostgreSQL dan kontrak OpenAPI mencakup 29 operasi. Laravel lulus 40 tes, Flutter lulus 30 tes dan 2 uji integrasi langsung, serta alur browser lulus. Rincian ada di [laporan tes](docs/test-reports/PHASE_02.md).
- **DONE** — Build APK debug lulus setelah akses artefak Flutter berlaku. Gradle selesai dalam 196,7 detik. APK memakai URL API emulator `http://10.0.2.2:3000/api/v1`. Uji perangkat Android dan build iOS belum dilakukan.
- Bootstrap PHPUnit kini memblokir pengujian jika koneksi tidak mengarah ke `rancak_trip_test`. Pengujian awal sebelum perbaikan menjalankan ulang migrasi pada database lokal pengembangan. Isi database sebelum pengujian awal tidak dapat dipastikan.
- [Panduan serah terima](docs/handoff/PHASE_02.md) memuat skema, cara menjalankan, konfigurasi sesi dan akses, serta catatan untuk Fase 3.

## Fase selanjutnya

- **Fase 2:** PASS pada gerbang implementasi.
- **Fase 3:** Gerbang implementasi lulus. Uji layanan peta berkunci dan iOS masih terbuka.
- **Fase 4:** Gerbang implementasi lulus pada lingkungan pengembangan dan pengujian.
- **Fase 5:** Gerbang implementasi lulus. Rincian pengujian tersedia pada catatan Fase 5 di bawah.
- **Fase 6:** QA lokal lulus; distribusi, beta dan penerimaan produksi masih terbuka.

Tidak melanjutkan fase berikutnya tanpa persetujuan pengguna.

## Fase 3 — Pokdarwis dan publikasi mandiri, 2 Desember 2026

Implementasi dan pemeriksaan konfigurasi tanpa kunci peta lulus. Pokdarwis dapat mendaftar, menerbitkan destinasi dan memperbarui informasi operasional dari situs dan Flutter. Super Admin memakai MFA untuk memoderasi setelah konten terbit. Draf, histori, pembatasan konten dan penangguhan organisasi dipisahkan. ID lama, favorit dan perjalanan dipertahankan melalui dua migration maju.

Laravel lulus 44 tes dengan 383 asersi. Flutter lulus analisis statis, 31 tes unit/widget dan dua uji integrasi langsung. Alur situs pada Chromium dan build Android debug lulus. Uji layanan Google Maps berkunci berstatus BLOCKED karena konfigurasi kunci kosong. Build iOS dan uji perangkat fisik masih terbuka.

Lihat [serah terima](docs/handoff/PHASE_03.md), [hasil pengujian](docs/test-reports/PHASE_03.md), dan [cakupan Fase 4–6](ROADMAP.md).

## Fase 4 — Media dan ekosistem UMKM, 3 Desember 2026

Pengelola dapat memproses foto dan video melalui antrean persisten, mengatur galeri draf serta menerbitkan revisi. UMKM dapat mendaftar mandiri, mengelola profil dan produk, melihat statistik serta menyediakan tautan kontak. Tamu dapat membuka katalog pada situs dan Flutter. Moderasi dengan MFA memeriksa ulang akses hingga URL turunan media.

Backend lulus 51 tes dengan 635 asersi. Flutter lulus 33 tes unit/widget dan dua pengujian API langsung. Chromium, pemulihan pekerja, adapter S3 lokal, migrasi dan build Android debug lulus. Uji perangkat fisik, iOS dan konfigurasi storage produksi masih terbuka. Rincian tersedia dalam [laporan pengujian](docs/test-reports/PHASE_04.md) dan [serah terima](docs/handoff/PHASE_04.md).

## Fase 5 — Administrasi dan ekosistem publik

Gerbang implementasi pada 3 Desember 2026 WIB lulus. Ditambahkan ulasan dan rating dengan pencegahan konflik kepentingan, laporan serta moderasi pascapublikasi, pengaduan privat, acara, berita, budaya, FAQ, analitik mitra/platform, administrasi akun, master, notifikasi dan audit. Lima migrasi aditif dijalankan pada pengujian kompatibilitas.

Backend lulus 59 tes dengan 845 asersi. Flutter lulus analisis, 36 tes unit/widget dan dua tes HTTP langsung. Kedua alur Chromium lulus dan APK Android debug berhasil dibangun. Verifikasi perangkat fisik dan persiapan rilis merupakan pekerjaan Fase 6. [Laporan pengujian](docs/test-reports/PHASE_05.md) · [Serah terima](docs/handoff/PHASE_05.md)

## Fase 6 — QA, keamanan dan kesiapan rilis

Audit memverifikasi 19 modul aktif. Lima defect implementasi diperbaiki, termasuk Laravel dengan dua advisori serta signing Android yang sebelumnya memakai kunci debug untuk release. Regresi backend lulus 61 tes dengan 851 asersi. Flutter serta alur Chromium, pengujian konkurensi, validasi migrasi dan latihan pemulihan PostgreSQL/media dijalankan lokal. APK debug, APK release dan AAB berhasil dikompilasi. Release belum ditandatangani. Staging, iOS, perangkat, UAT dan persetujuan distribusi tetap terbuka. [Bukti pengujian](docs/test-reports/PHASE_06.md) · [penilaian A–D](docs/release/RELEASE_READINESS_REPORT.md).
