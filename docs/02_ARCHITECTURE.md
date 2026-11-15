# Arsitektur teknis — greenfield

## Struktur repository target
```
apps/mobile/                 Flutter Android+iOS satu codebase
services/api/                Laravel REST API
contracts/                   Contoh payload, OpenAPI setelah fase 1
docs/                        Spesifikasi + dokumentasi implementasi
modules/                     Modul per fitur
prompts/                     Task per fase
reference/                   Laporan & flowchart sumber
PROGRESS.md                  Status implementasi nyata
IMPLEMENTATION_PLAN.md       Catatan implementasi fase
```

## Stack final/default
- Flutter stable yang kompatibel dengan toolchain tersedia. Android & iOS directories dibuat oleh `flutter create` (jangan `--platforms android` saja). `go_router`, state management Riverpod atau alternatif tunggal yang diargumentasikan, `dio`/http konsisten, secure storage untuk token.
- Laravel versi stabil kompatibel PHP yang tersedia + PostgreSQL; Sanctum token API untuk mobile, policies/gates, Form Requests, API Resources, queue database untuk awal, scheduler.
- PostgreSQL, foreign keys, indeks, UTC in storage. Pemakaian koordinat `latitude/longitude` numerik cukup untuk MVP; PostGIS hanya ketika pencarian spasial benar-benar dibutuhkan.
- File dev Laravel public/private disk; production adapter S3-compatible untuk foto/video, upload privat dengan URL terkontrol, queued processing. Video metadata duration dari server/ffprobe jika tersedia. Transcode scalable di fase media.
- Deep-link Google Maps menggunakan URL yang sudah di-allowlist; tidak memerlukan API key Maps bila hanya membuka tautan eksternal.
- Error JSON stabil, paging untuk koleksi, versi API `/api/v1`, route middleware policy.

## Pola mobile
- Satu shell aplikasi, route tree public/auth/role-specific; mobile dashboards untuk semua operator dan admin; UI review media, form Pokdarwis, audit read-only.
- Separation `features/{auth,destinations,partner,media,operations,itinerary,umkm,guides,reviews,support,admin,audit}` dengan presentation/domain/data agar maintainable.
- Role dan izin dikirim backend, tetapi setiap endpoint tetap mengecek otorisasi server. Role aktif dikirim header `X-Active-Role` atau dipilih via endpoint session, implementasi harus konsisten.
- Flutter platform Android/iOS: URL launcher, image/video player, file picker, permissions only when needed, screen rotation and offline/error fallback.

## Operasional developer
- `.env.example` API; `.env` digitignore; Docker Compose optional untuk PostgreSQL (jangan wajib Docker agar mudah di Windows).
- CLI perintah bootstrap tertulis detail. Jangan generate credentials ke repo. Seeder memasukkan akun development default HANYA dalam mode local/test dan password dari environment, bukan hardcode di dokumen.
- `dart format`, `flutter analyze`, `flutter test`, `php artisan test`, migration fresh seed in test DB; lint CI ketika tersedia.
- iOS build hanya dianggap selesai bila dijalankan pada Mac/Xcode; proyek iOS disiapkan sejak fase 1.
