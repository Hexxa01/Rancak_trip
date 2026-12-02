# Serah terima Fase 3

## Menjalankan dan mencoba

Jalankan layanan sesuai README_RUN dengan PostgreSQL 15+ dan terapkan `php artisan migrate --no-interaction`. Untuk pengembangan gunakan seed lokal dan pekerja antrean email Fase 2. Situs berada pada `/wisata`. Flutter menggunakan `API_BASE_URL` yang menunjuk ke `/api/v1`. Role dan validasi berlaku untuk token Sanctum dan untuk sesi web dengan CSRF.

Pada Profil akun Wisatawan yang telah memverifikasi email, pilih **Daftar Pokdarwis**, isi organisasi dan wilayah. Setelah aktivasi, kelola draf dari dasbor Pokdarwis. Periksa pratinjau lalu terbitkan. Untuk merevisi, simpan draf, periksa detail sebagai tamu, lalu terbitkan perubahan. Super Admin dapat mencari organisasi/destinasi dan melakukan moderasi dengan MFA segar serta alasan. Kode email pengembangan tetap memakai kotak surat privat Fase 2.

## Model data dan kompatibilitas

| Entitas | Perubahan |
| --- | --- |
| organizations, organization_members | Pendiri unik, profil organisasi, kontak privat, alasan penangguhan dan keanggotaan aktif. Satu transaksi mengunci akun, membuat organisasi, membership, grant dan jejak audit |
| user_roles | Status ACTIVE tersedia bagi Pokdarwis. Grant APPROVED sebelumnya tetap tunduk pada pemeriksaan keanggotaan dan organisasi. Grant PENDING dan SUSPENDED tetap dibatasi |
| destinations | ID lama tetap sama. Kolom katalog menyimpan proyeksi terbit. draft_content menyimpan draf, edit_version mendeteksi konflik, published_at mencatat waktu terbit baru. moderation_reason menyimpan pembatasan terpisah. Kategori draf dapat kosong |
| destination_revisions | Histori versi dan snapshot awal dengan status asal. Pasangan destinasi dan nomor versi unik |
| partner_events | Aktor, peran, organisasi, destinasi, tindakan, rincian dan waktu. Perubahan status operasional tercatat terpisah dari publikasi |
| partner_notifications | Notifikasi privat terkait peristiwa, penerima, dan waktu dibaca |
| destination_activity | Pengambilan detail, penambahan/penghapusan favorit, klik kontak. Hitungan mencerminkan permintaan, bukan jumlah pengunjung unik |
| favorites, itinerary_stops | FK lama dipertahankan. Detail tujuan yang tidak tersedia disamarkan pada itinerary, termasuk harga. Catatan pribadi wisatawan tetap tersimpan |

Migration maju mengambil snapshot data lama dan memperluas constraint. Konten pending tetap privat. Penangguhan, relasi dan sumber histori lama dipertahankan. Tautan Maps lama yang belum layak tayang tetap ditahan hingga pemilik menyimpan dan menerbitkan revisi yang valid. Rollback memerlukan cadangan karena menghapus kolom/tabel baru dapat menghilangkan histori.

```mermaid
flowchart LR
  Akun[Akun aktif dan email terverifikasi] --> Org[Organisasi dan keanggotaan aktif]
  Org --> Draf[Draf privat]
  Draf -->|Validasi dan transaksi| Terbit[Versi terbit]
  Terbit -->|Edit| Draf
  Terbit -->|Pemilik| Arsip[Diarsipkan]
  Arsip -->|Terbitkan ulang| Terbit
  Terbit --> Filter{Organisasi aktif dan konten terlihat}
  Filter -->|Ya| Publik[Katalog, peta, favorit dan rekomendasi]
```

```mermaid
erDiagram
    USERS ||--o{ ORGANIZATION_MEMBERS : bergabung
    ORGANIZATIONS ||--o{ ORGANIZATION_MEMBERS : memiliki
    ORGANIZATIONS ||--o{ DESTINATIONS : mengelola
    DESTINATIONS ||--o{ DESTINATION_REVISIONS : menyimpan
    ORGANIZATIONS ||--o{ PARTNER_EVENTS : mencatat
    PARTNER_EVENTS ||--o{ PARTNER_NOTIFICATIONS : menghasilkan
    DESTINATIONS ||--o{ DESTINATION_ACTIVITY : menghasilkan
```

## Lokasi dan publikasi

Koordinat WGS84 divalidasi terhadap batas numerik. Data referensi wilayah mencantumkan kabupaten/kota, tanpa poligon batas resmi. Pengisian koordinat serta tautan Google Maps eksternal dapat digunakan tanpa kunci. Tautan masukan pengguna tidak diambil oleh server. Uji penyedia peta dengan kredensial terpisah memerlukan akses Google Maps berizin. Batasi kunci web ke origin yang disetujui, kunci Android ke package dan sertifikat aplikasi, serta kunci iOS ke bundle ID. Batasi API yang diaktifkan untuk setiap kunci.

Operasi menyimpan draf, mengarsipkan, dan menerbitkan mengharuskan edit_version terbaru melalui parameter version. Konflik menghasilkan HTTP 409. Status operasional dan moderasi disimpan di luar draf. Publikasi tidak menggantikan keduanya. API publik menyaring konten tersembunyi dan organisasi yang ditangguhkan. Akun publik tidak dapat membaca histori atau draf.

## Konfigurasi peta dan batas validasi

Situs dan Flutter dapat membuka `/wisata/peta`. Pada Flutter, pemilih lokasi menggunakan peramban perangkat. Pengelola dapat menyalin koordinat dari pemilih dan menempelkannya melalui tombol di formulir. Pada situs, pemilih mengembalikan koordinat melalui pesan yang diperiksa origin dan jendela pengirimnya.

Biarkan `GOOGLE_MAPS_BROWSER_KEY` kosong untuk mode koordinat. Untuk lingkungan yang telah memiliki layanan Google Maps berizin, isi variabel tersebut di konfigurasi layanan Laravel dan batasi kunci ke Maps JavaScript API serta origin situs yang tepat. Karena kedua klien membuka laman web yang sama, konfigurasi ini memakai pembatasan referrer web. Jangan menggunakan kunci server privat. Penggunaan SDK native terpisah tidak diperlukan untuk alur ini.

Migration `2026_12_03_000002_link_published_revisions` menetapkan pointer `published_version` dengan FK gabungan ke revisi milik destinasi yang sama. Draf lama berstatus pending atau ditolak direkonsiliasi ke DRAFT setelah status asalnya terekam. Tiga destinasi terbit sebelumnya tetap tampil. Penggantian proyeksi dan pointer terjadi dalam transaksi yang sama.

## API

Prefix untuk aplikasi adalah `/api/v1`. Situs menggunakan sesi dengan CSRF pada `/wisata/api` untuk permintaan privat. Daftar lengkap parameter, respons dan kode kesalahan tersedia pada [OpenAPI](../../contracts/openapi.json).

| Kelompok | Operasi |
| --- | --- |
| Pendaftaran | POST partner/onboarding. Respons 201 untuk aktivasi awal, 200 untuk pengulangan yang cocok |
| Organisasi | GET partner/organizations, PATCH partner/organizations/{organization} |
| Destinasi organisasi | GET dan POST destinations di bawah organisasi, GET detail untuk pratinjau, histori revisi, aktivitas dan histori operasional |
| Publikasi dan operasi | POST draft, publish, archive dengan version. PUT status dengan operation_status dan alasan jika tutup |
| Publik | GET destinations/map, GET destinasi dan rekomendasi, POST destinations/{id}/contact untuk mencatat klik |
| Moderasi | GET moderation/organizations, destinations, detail masing-masing dan audit. POST restrict dan restore dengan alasan |
| Notifikasi | GET notifications menyertakan jumlah belum dibaca. PUT notifications/{id}/read |

Untuk validasi migrasi mandiri, jalankan `sh scripts/test-migrasi-pokdarwis.sh` dari root pada Compose pengembangan. Skrip membuat database uji baru, memasukkan keadaan Fase 2, menerapkan dua migration Fase 3, dan memeriksa referensi serta status dengan PostgreSQL. Database uji dipertahankan untuk inspeksi. Variabel `RANCAK_COMPOSE` dapat menunjuk ke pembungkus Compose pengembangan.

Persyaratan dokumen identitas tambahan, mekanisme pemindahan organisasi, poligon resmi, dan layanan berbayar masih di luar konfigurasi yang disetujui. Fase 4 dapat memakai identitas organisasi, revisi terbit dan moderasi ini. Cakupan pengembangan berikutnya tercatat di [peta jalan](../../ROADMAP.md).
