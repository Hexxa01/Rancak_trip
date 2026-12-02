# Keputusan implementasi fase 1

**Acuan aktif sejak 2 Desember 2026.** Ikuti [keputusan produk](../DECISIONS.md), [kontrak API](../contracts/openapi.json), [entitas dan alur penerbitan](handoff/PHASE_03.md) dan [peta jalan](../ROADMAP.md). Pokdarwis menerbitkan sendiri. Super Admin memoderasi setelah terbit. Peran aktif mencakup Wisatawan, Pokdarwis, UMKM dan Super Admin.

## Catatan rancangan awal (historis)

Keputusan langsung pengguna mengikat. Paket v3 adalah spesifikasi; referensi v2.2
hanya konteks. Dokumen paket tidak dianggap sebagai bukti aplikasi sudah berjalan.

- **ASSUMPTION:** Laravel 12, PHP >=8.3, PostgreSQL >=15 (validasi pada 17), Flutter
  3.44.0/Dart 3.12.0. Composer platform PHP 8.3 menjaga kompatibilitas lockfile.
  Dockerfile development berisi CLI + Composer dan ekstensi PostgreSQL; native PHP
  tetap didukung. Tidak ada pipeline Node/Vite atau dashboard web.
- **ASSUMPTION:** ID bigint konsisten. Kolom `province_id` FK menggantikan duplikasi
  `province_code` di wilayah; resource tetap mengirim kode provinsi. Kode wilayah
  memakai kode **BPS** empat digit, bukan kode Kemendagri bertitik.
- Master provinsi/wilayah, kategori, fasilitas, role/assignment, organisasi dan
  membership disiapkan; belum ada autentikasi, grant, atau endpoint mutasi. Delapan
  role terautentikasi; Tamu bukan role database. Scoped RBAC fase 2/3 belum diklaim
  selesai. Unique nullable scope memakai PostgreSQL `NULLS NOT DISTINCT`.
- `publication_status=PUBLISHED` menandai snapshot informasi utama approved.
  Resource publik memakai whitelist field eksplisit. Maps dipisahkan status
  approval-nya dan divalidasi ulang saat dibaca; media selalu array kosong sampai
  fase 4. Tidak membuat workflow review palsu atau memublikasikan draft.
- Operasional hanya dibaca dalam fase 1. CHECK DB menolak non-OPEN tanpa alasan.
  Waktu UTC, label manual, dan perkiraan buka tidak pernah otomatis membuka status.
  Endpoint mutasi/history/audit dikerjakan pada fase 3 bersama otorisasi.
- **ASSUMPTION:** pencarian nama case-insensitive PostgreSQL ILIKE dengan escape
  wildcard, urutan nama+ID stabil, halaman 12 default/maksimum 50. Filter kategori
  menggunakan slug. Endpoint master kategori/fasilitas melengkapi filter.
- Riverpod 3 untuk dependency injection dan async state; Dio konsisten untuk HTTP;
  go_router untuk routing; url_launcher untuk Maps. Token storage baru diperlukan
  pada fase 2. Retry UI eksplisit; tidak ada API key Maps maupun geolokasi pengguna.
- Guest home adalah landing/splash ringan tanpa delay buatan. Material 3 Bahasa
  Indonesia, form 360dp+, error/empty/loading/retry. Tidak ada data katalog lokal
  tersembunyi yang menggantikan API saat koneksi gagal.
- Shell semua role ada di mobile. `/dashboard/:role` menolak guest, role yang tidak
  diberikan dan role yang tidak aktif. Pratinjau statis `/preview/roles` hanya pada
  debug, jelas berlabel PRATINJAU, tanpa data privat/aksi/grant. Login dan pemilihan
  role sesungguhnya fase 2; shell tidak membuktikan backend RBAC.
- Native Android/iOS dihasilkan `flutter create --platforms=android,ios`.
  Android INTERNET permission; cleartext hanya debug. iOS mengizinkan local
  networking, bukan arbitrary loads; gunakan HTTPS untuk perangkat/rilis.
  Release menolak API_BASE_URL non-HTTPS. Tidak ada klaim build iOS di Linux.
- Seeder idempotent, tanpa akun/kredensial default. Destinasi/organisasi fiktif hanya
  di local/testing. Tiga destinasi published, satu draft, satu pending lintas wilayah;
  jam/fasilitas juga contoh. Koordinat dan Maps seed null agar tak menunjuk tempat asli.
  Seeder tidak membuat data destinasi produksi. CRUD admin ditunda sesuai fase 3/5.

Provenance wilayah dan batas verifikasi: [REGION_DATA.md](REGION_DATA.md).
