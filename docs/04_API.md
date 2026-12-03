# REST API contract — baseline `/api/v1`

**Acuan aktif sejak 2 Desember 2026.** Ikuti [keputusan produk](../DECISIONS.md), [kontrak API](../contracts/openapi.json), [entitas dan alur penerbitan](handoff/PHASE_03.md) dan [peta jalan](../ROADMAP.md). Pokdarwis menerbitkan sendiri. Super Admin memoderasi setelah terbit. Peran aktif mencakup Wisatawan, Pokdarwis, UMKM dan Super Admin.

## Catatan rancangan awal (historis)

JSON: `{ "data": ..., "meta": ..., "message": ... }` untuk sukses, `{ "message": "...", "errors": {"field":["..."]}, "code":"..." }` error. HTTP 401 unauth, 403 forbidden, 404 no scope/leak resource, 422 validation, 409 conflict. Semua mutasi menggunakan access token dan validasi policy.

## Public
- GET `/regions` (kabupaten/kota seluruh Sumbar); GET `/categories` dan `/facilities`.
- GET `/destinations?search=&region_id=&category=&status=&page=` hanya published; GET `/destinations/{id}` detail approved; GET `/destinations/{id}/media` approved; GET `/umkm`, `/umkm/{id}`, `/guides`, `/guides/{id}`.
- Read status mengembalikan `operation_status`, `status_reason`, `estimated_reopen_at`, `status_updated_at`, `status_source: "MANUAL_BY_MANAGER"`.

## Auth dan wisatawan
- POST `/auth/register`, POST `/auth/login`, POST `/auth/logout`, GET `/auth/me`, POST `/auth/forgot-password` (dev mail log sink), POST `/auth/reset-password`, POST `/auth/select-role`.
- GET/POST/DELETE `/me/favorites`; GET/POST/PATCH/DELETE `/me/itineraries` dan child days/items; POST `/reviews`, GET `/destinations/{id}/reviews`, POST `/reports`, GET/POST `/support/cases`, GET/POST `/support/cases/{id}/messages`.

## Mitra/Pokdarwis
- POST `/partners/applications`, GET `/partners/me`.
- GET/POST `/partners/destinations`, GET/PATCH `/partners/destinations/{id}`, POST `/partners/destinations/{id}/submit`.
- PATCH `/partners/destinations/{id}/operation-status` -> immediate persist+history+audit, reason mandatory for non-open.
- PUT `/partners/destinations/{id}/maps` -> pending approval for published destination, support draft; frontend sanitizes but backend final validation.
- Untuk galeri destinasi, gunakan pustaka aset privat dan revisi terbit sesuai kontrak Fase 4.
- UMKM menerbitkan profil dan produk mandiri melalui entri katalog.

## Admin mobile
- GET `/admin/dashboard`, `/admin/approvals`, POST `/admin/approvals/{id}/approve`, POST `/admin/approvals/{id}/reject`; CRUD `/admin/regions` restricted Super Admin or safe-read; GET `/admin/reports`, PATCH `/admin/reports/{id}`; GET `/admin/users` and role grants restricted.
- GET `/cs/cases`, PATCH `/cs/cases/{id}`, POST `/cs/cases/{id}/messages`.
- GET `/audit/logs` for auditor/super admin restricted; no mutations for auditor.

## Security contracts
- Validate tenant and region authorization using server-side resource lookups and policies; do not trust region/tenant from client.
- Google Maps URL allowlist exact HTTPS hosts/path; no arbitrary URL fetch from backend. Short links may remain opaque but link handling must not follow redirects server-side without SSRF protection.
- File upload images/videos: MIME sniff, max byte length, duration server-side; content security review; upload storage private until approved/public delivery.
- Pagination max page size (e.g. 50), rate limit login/upload/reports, API errors localized where practical.

## Examples
Lihat `contracts/examples.json` untuk JSON response target; Codex membuat OpenAPI lengkap untuk endpoint yang benar-benar diimplementasikan dan mengembangkannya per fase.

## Implementasi Wisatawan Fase 2

Kontrak yang berlaku tersedia di [OpenAPI](../contracts/openapi.json).
Flutter memanggil `/api/v1` dengan token Sanctum. Situs `/wisata` memakai
route privat `/wisata/api` dengan cookie dan proteksi CSRF. Katalog publik tetap
dapat dibaca pada `/api/v1`.

- `POST /auth/register|login|logout|renew|verify-email|send-verification|forgot-password|reset-password|select-role`.
- `GET /auth/me` dan `PATCH /auth/me` untuk profil. `GET /auth/roles` untuk daftar grant yang sah. `GET /auth/admin-access` hanya untuk Super Admin dengan MFA masih berlaku.
- `GET /me/favorites` serta `GET|PUT|DELETE /me/favorites/{destination}`. `PUT` idempoten dan mewajibkan destinasi terbit.
- `GET|POST /me/itineraries` serta `GET|PATCH|DELETE /me/itineraries/{itinerary}`. PATCH memuat versi dan susunan hari/persinggahan yang menggantikan agregat dalam satu transaksi.
- `GET /destinations/recommendations`. Filter status bawaan `OPEN`, dengan wilayah, kategori, fasilitas, harga dan anggaran opsional.

## Media dan UMKM

Kontrak mesin berada di `contracts/openapi.json`. Semua jalur berikut berada di bawah `/api/v1`. Situs memakai sesi dan CSRF pada jalur privat `/wisata/api`.

| Jalur | Fungsi |
|---|---|
| GET businesses, GET businesses/{entry} | Direktori dan detail terbit beserta galeri. |
| POST businesses/{entry}/contact/{channel} | Telepon atau WhatsApp sesuai data profil. |
| POST umkm/onboarding | Aktivasi mandiri oleh Wisatawan terverifikasi. |
| GET umkm/organizations, GET umkm/organizations/{org}/analytics | Organisasi dan statistik dalam cakupan aktif. |
| GET, POST umkm/organizations/{org}/entries | Daftar privat atau draf produk baru. |
| GET umkm/organizations/{org}/entries/{entry} | Versi, draf, data terbit dan histori. |
| POST …/entries/{entry}/{draft,publish,archive,delete} | Perubahan dengan versi yang diharapkan. Hapus hanya untuk produk. |
| GET, POST organizations/{org}/{destinations,entries}/{id}/media | Daftar aset privat atau inisiasi unggah. |
| POST assets/{uuid}/upload, GET assets/{uuid} | Unggah multipart dan periksa status. |
| POST assets/{uuid}/{retry,remove} | Proses ulang atau hapus logis. |
| GET assets/{uuid}/{thumbnail,content}, GET media/{uuid}/{thumbnail,content} | Pratinjau berotorisasi atau turunan publik dengan pemeriksaan visibilitas setiap kali. |
| GET moderation/catalog/{assets,entries}, POST moderation/catalog/{assets,entries}/{id}/{restrict,restore} | Daftar moderasi dan tindakan dengan alasan, MFA dan audit. |
| GET moderation/catalog/organizations/{org}/analytics | Statistik organisasi untuk Super Admin dengan MFA. |

## Kontrak ekosistem Fase 5

Spesifikasi mesin tersedia di `contracts/openapi.json` versi 0.5. Prefix aplikasi adalah `/api/v1`. Untuk operasi privat, situs menggunakan `/wisata/api` dengan sesi server dan CSRF. Flutter menggunakan sesi bearer. Parameter `page` berpangkal pada 1. Rute administrasi memverifikasi peran aktif serta MFA; rute organisasi memverifikasi keanggotaan di server.

| Sumber daya | Operasi |
|---|---|
| Ulasan | `GET destinations/{id}/reviews`, `GET me/reviews`, `GET/PUT/DELETE me/destinations/{id}/review`. PUT menerima `rating` 1–5 dan `body` hingga 2000 karakter. Rating rata-rata dan jumlah terdapat di katalog, detail dan rekomendasi. Filter `min_rating` memakai nilai rata-rata. |
| Laporan dan kasus | `GET/POST me/reports`, `GET/POST administration/cases`, `GET administration/cases/{id}`, `POST administration/cases/{id}/{action}` dan `GET administration/reviews`. UUID media dan ID numerik objek lain dikirim sebagai string dalam laporan. |
| Pengaduan | `GET/POST me/tickets`, `GET me/tickets/{id}`, `POST me/tickets/{id}/updates`. Admin menggunakan padanan prefix `administration/tickets` untuk membaca dan menangani. |
| Editorial | `GET editorial/{kind}` dan detail dengan ID. Nilai kind adalah event, news, culture, faq. Filter publik mencakup q, category, region_id serta from, until dan upcoming untuk acara. `GET help/contact` mengembalikan email bantuan atau null. |
| Pengelola editorial | `GET/POST administration/editorial/{kind}`, detail dengan ID, lalu POST ke draft, publish atau archive dengan version. Draf menerima content. Daftar dan pembuatan sesi media melalui `administration/editorial-media/{id}`. Unggah dan pemrosesan menggunakan jalur aset Fase 4. Kategori dibaca melalui `editorial-categories/{kind}` dan dikelola melalui prefix administrasi. |
| Akun dan master | Daftar/detail `administration/users`, tindakan suspend, restore, revoke, role-suspend dan role-restore. Tindakan peran memerlukan grant_id. Alasan wajib. Daftar/tulis `administration/master/{type}` untuk categories dan facilities. `GET/PUT administration/settings` untuk kontak bantuan. |
| Pemeriksaan | Daftar/detail organisasi, destinasi, media dan entri melalui `moderation`. Pratinjau privat turunan siap melalui `moderation/catalog/assets/{asset}/preview/{variant}`. Riwayat lintas modul di `GET administration/audit`. |
| Statistik dan notifikasi | `GET administration/overview` mendukung days dan region_id. `GET {partner,umkm}/organizations/{id}/statistics` mendukung days bernilai 1, 7 atau 30. `GET notifications`, `PUT notifications/{id}/read`, `PUT notifications/read-all`. |

Respons 201 menandakan pembuatan. Akses tanpa sesi menghasilkan 401, pelanggaran hak akses 403, objek privat di luar cakupan atau konten tidak tersedia 404. Konflik versi, duplikasi laporan atau transisi ilegal menghasilkan 409. Masukan tidak valid menghasilkan 422 dan pembatasan frekuensi menggunakan 429.
