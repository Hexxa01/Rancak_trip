# Data model / migrations baseline

**Acuan aktif sejak 2 Desember 2026.** Ikuti [keputusan produk](../DECISIONS.md), [kontrak API](../contracts/openapi.json), [entitas dan alur penerbitan](handoff/PHASE_03.md) dan [peta jalan](../ROADMAP.md). Pokdarwis menerbitkan sendiri. Super Admin memoderasi setelah terbit. Peran aktif mencakup Wisatawan, Pokdarwis, UMKM dan Super Admin.

## Catatan rancangan awal (historis)

Semua tabel memiliki PK (UUID atau bigint konsisten), created_at/updated_at, indeks FK. DB PostgreSQL. `deleted_at` hanya jika dibutuhkan. Gunakan migrations Laravel + factories/test fixtures.

|Tabel|Kolom utama|Catatan|
|---|---|---|
|users|id, name, email(unique), password, is_active|Autentikasi|
|roles, user_roles|user_id, role_code, organization_id nullable, region_id nullable|Pemilihan role aktif; izin scoped|
|regions|id, province_code, regency_code, name, type|Sumatera Barat seluruh kab/kota|
|organizations|id, type(POKDARWIS/UMKM/GUIDE), name, region_id, verification_status|Tenant|
|organization_members|organization_id, user_id, membership_role|Membership|
|verification_requests|id, organization_id, status, submitted_at, decision_by, decision_reason|Approval mitra|
|destinations|id, organization_id, region_id, name, slug, summary, description, address, lat nullable, lng nullable, google_maps_url nullable, operation_status, status_reason, estimated_reopen_at nullable, status_updated_at, status_updated_by, publication_status, is_demo|Penting: approved published Maps dan content revisions terpisah|
|destination_change_requests|id, destination_id, requested_by, payload_json, status, reviewed_by, reason, reviewed_at|Draft versi baru; jangan overwrite versi approved|
|destination_media|id, destination_id, type(PHOTO/VIDEO), category(COVER/ATMOSPHERE/FACILITY/SHORT_VIDEO), storage_key, thumbnail_key nullable, caption, alt_text, sort_order, approval_status, is_current, created_by|Only approved displayed; persetujuan album baru|
|operation_status_history|id, destination_id, old_status, new_status, reason, estimated_reopen_at, changed_by, changed_at|Append-only/audit|
|opening_hours|id, destination_id, weekday, opens_at, closes_at, is_closed|Berbeda dari operation_status|
|facilities, destination_facilities|id, name; destination_id, facility_id|Master dan pivot|
|favorites|user_id, destination_id, created_at|Unique per user/destination|
|itineraries|id, user_id, name, start_date nullable, end_date nullable, note, share_token nullable|Private default|
|itinerary_days, itinerary_items|itinerary_id, day_index; day_id, destination_id, order_index, notes|Multi-day|
|umkm_profiles, catalog_items|organization_id, description, contact_public; title, description, price_info nullable, is_demo|Informasi saja, no shopping cart|
|guide_profiles, guide_services|organization_id, bio, languages, area; name, description, price_info nullable|Informasi saja|
|reviews|id, user_id, destination_id, rating(1..5), text, status, reviewed_by|Tidak ada verified badge|
|content_reports|id, reporter_id, target_type, target_id, reason, status|Review admin|
|support_cases, support_messages|id, created_by, assigned_to nullable, subject, status; case_id, sender_id, body|Support, bukan booking|
|notifications|id, user_id, type, payload_json, read_at|Non-transaksi|
|audit_logs|id, actor_id, active_role, action, resource_type, resource_id, before_json, after_json, timestamp|Jangan simpan secret/PII berlebihan|

## Aturan konsistensi
- UNIQUE favorit; UNIQUE region regency_code; satu media cover CURRENT approved per destination via constraint/service transaction.
- Saat status OPEN: reason/reopen boleh null; saat non-OPEN reason nonblank (validator dan CHECK bila didukung).
- `estimated_reopen_at` = nullable. Jangan ubah otomatis ke OPEN ketika tanggal terlewati.
- Admin wilayah review hanya untuk `destinations.region_id` sesuai assignment (jika admin multi-wilayah, buat user_region_assignments).
- Gunakan transaksi DB untuk review/publish, perbaiki race conditions.
- Tidak boleh membuat tabel bookings/payments/accommodations/transports/refunds/ledgers/payouts/tickets/checkins.
- Dokumentasikan pilihan implementation detail yang berbeda dari blueprint ini di `docs/ARCHITECTURE_DECISIONS_IMPLEMENTED.md`.

## Media dan katalog Fase 4

```mermaid
erDiagram
    ORGANIZATIONS ||--o{ BUSINESS_ENTRIES : memiliki
    BUSINESS_ENTRIES ||--o{ BUSINESS_REVISIONS : menerbitkan
    BUSINESS_ENTRIES ||--o{ BUSINESS_ACTIVITY : mencatat
    ORGANIZATIONS ||--o{ MEDIA_ASSETS : mengelola
    USERS ||--o{ MEDIA_ASSETS : mengunggah
    DESTINATIONS o|--o{ MEDIA_ASSETS : galeri
    BUSINESS_ENTRIES o|--o{ MEDIA_ASSETS : galeri
```

| Entitas atau kolom | Arti dan integritas |
|---|---|
| organizations | Kombinasi pendiri dan tipe unik. Memungkinkan satu pemilik mengelola satu Pokdarwis serta satu UMKM. |
| business_entries | Satu profil per organisasi dan banyak produk. JSONB draft/published, versi, waktu publikasi, status, alasan pembatasan dan penghapusan logis. |
| business_revisions | Snapshot terbit dengan kombinasi ID entri dan versi unik. |
| media_assets | UUID aset, organisasi, pengunggah, tepat satu FK induk, UUID permintaan unik per pengguna, format, ukuran, dimensi, durasi, percobaan, waktu kedaluwarsa dan status. |
| destinations.published_gallery | Daftar terurut ID media dan metadata presentasi dari revisi terbit. Data lama dengan nilai kosong menghasilkan galeri kosong. |
| business_activity | Baris aktivitas view, telephone atau whatsapp per entri dan waktu. Tanpa nomor telepon pengunjung. |

Migrasi `2026_12_04_000001_create_media_and_catalog` mempertahankan ID dan data lama. Rollback otomatis diblokir untuk menjaga histori. Gunakan cadangan terverifikasi untuk pemulihan.

## Ekosistem publik dan administrasi Fase 5

Lima migrasi berawalan `2026_12_05` dijalankan berurutan pada PostgreSQL. Migrasi menambah struktur dan mempertahankan ID destinasi, organisasi, media, akun, favorit serta perjalanan lama. Pengembalian yang memerlukan penghapusan data harus melalui pemulihan cadangan yang disetujui.

```mermaid
erDiagram
    users ||--o{ destination_reviews : menulis
    destinations ||--o{ destination_reviews : diulas
    users ||--o{ content_reports : melaporkan
    moderation_cases ||--o{ content_reports : menghimpun
    users ||--o{ support_tickets : mengajukan
    support_tickets ||--o{ ticket_updates : memiliki
    users ||--o{ editorial_entries : menyunting
    editorial_entries ||--o{ editorial_revisions : menyimpan
    editorial_entries ||--o{ editorial_views : dibaca
    editorial_entries o|--o{ media_assets : menggunakan
    partner_events ||--o{ partner_notifications : memberitahu
```

| Migrasi | Data dan integritas |
|---|---|
| 000001 | `destination_reviews` memiliki FK pengguna dan destinasi, satu pasangan unik untuk seluruh riwayat, batas rating 1–5, waktu edit, hapus logis, alasan moderasi dan indeks parsial ulasan terlihat. |
| 000002 | `moderation_cases` menyimpan jenis serta ID objek lintas tabel, status, pemeriksa dan hasil. Server memeriksa objek sesuai jenis. Indeks unik parsial membatasi satu kasus aktif per objek. `content_reports` memiliki FK kasus dan pelapor serta keunikan per pasangan. `support_tickets` memiliki nomor UUID unik, pemilik dan status. `ticket_updates` merekam pelaku, tanggapan dan penanda internal. |
| 000002 | `editorial_entries` menyimpan jenis, slug unik, draf JSONB, salinan terbit, versi dan waktu publikasi. `editorial_revisions` memiliki pasangan konten-versi unik. Peristiwa platform dapat terjadi tanpa organisasi. Notifikasi dapat dibatasi per peran. |
| 000003 | `platform_settings` menyimpan kontak bantuan. `editorial_views` menghubungkan tayangan dengan artikel dan waktu. Kategori destinasi serta fasilitas memperoleh status aktif dan urutan. Grant menyimpan status sebelum penangguhan dan peristiwa mendukung ID korelasi. |
| 000004 | Media dapat memiliki induk editorial. Kendala basis data mewajibkan tepat satu induk dan mempertahankan cakupan organisasi pada media mitra. |
| 000005 | `editorial_categories` menyimpan kode stabil per jenis, label, urutan dan keaktifan. Migrasi mengisi kategori yang sudah dipakai dengan membaca versi draf serta terbit. |
