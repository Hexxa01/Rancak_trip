# Product Requirements — Rancak Trip 3.0 build baseline

**Acuan aktif sejak 2 Desember 2026.** Ikuti [keputusan produk](../DECISIONS.md), [kontrak API](../contracts/openapi.json), [entitas dan alur penerbitan](handoff/PHASE_03.md) dan [peta jalan](../ROADMAP.md). Pokdarwis menerbitkan sendiri. Super Admin memoderasi setelah terbit. Peran aktif mencakup Wisatawan, Pokdarwis, UMKM dan Super Admin.

## Catatan rancangan awal (historis)

Sumber konsep: `reference/Laporan_Rancak_Trip_v2_2.docx`. Keputusan implementasi ini dibuat untuk memudahkan Codex; fitur yang tidak disebut adalah out-of-scope kecuali diperlukan secara teknis.

## Tujuan
Aplikasi Flutter Android+iOS, satu aplikasi multi-role untuk eksplorasi dan perencanaan wisata seluruh Sumatera Barat serta pengelolaan informasi destinasi oleh Pokdarwis, UMKM, pemandu, CS, admin dan auditor. Laravel API sebagai sumber data tunggal.

## Matriks capability
|Role|Menu/kegiatan|Batas|
|---|---|---|
|Tamu|Beranda, pencarian/filter, detail destinasi, galeri approved, status, Maps, katalog UMKM & pemandu|Tidak menyimpan favorit, itinerary pribadi, ulasan|
|Wisatawan|Tamu + profil, favorit, itinerary multi-hari, ulasan, laporan konten, tiket bantuan|Hanya data sendiri|
|Pokdarwis|Dashboard, destinasi saya, form lengkap, lokasi Maps, jam, status, fasilitas, foto/video, riwayat pengajuan|Hanya organisasi/destinasi authorized|
|Mitra UMKM|Dashboard, profil usaha, katalog produk/harga informatif, media|Hanya usaha sendiri; tanpa order|
|Pemandu Wisata|Dashboard, profil/kompetensi, area, daftar jasa/jadwal informatif|Tanpa pesanan|
|Operator CS|Dashboard kasus bantuan, jawab, eskalasi|Tidak menyetujui konten tanpa izin|
|Admin Wilayah|Dashboard wilayah, review mitra/destinasi/media/Maps, laporan konten|Hanya kabupaten/kota yang ditugaskan|
|Super Admin|Dashboard semua wilayah, master data, akun, peran, approval, audit, data demo|Perubahan kritis harus tercatat|
|Auditor|Dashboard audit dan laporan ringkas|Read-only|

## Modul produk
A. Auth/role switching; B. katalog/filter kabupaten/kota, kategori, pencarian & detail; C. Google Maps URL dan navigasi eksternal; D. foto/video; E. status manual; F. favorit, itinerary; G. onboarding mitra, UMKM, pemandu; H. ulasan/reports/CS; I. mobile admin/auditor.

## Status dan media
- OPEN/TEMPORARILY_CLOSED/UNDER_MAINTENANCE dengan label Buka/Tutup Sementara/Dalam Perawatan. Alasan wajib pada dua status terakhir, estimasi kembali opsional; show last_updated_by_role and timestamp, jangan tulis live status.
- Foto kategori COVER/ATMOSPHERE/FACILITY dan video SHORT_VIDEO; cover approved tepat satu per destinasi bila ada; video tanpa autoplay; text alternative untuk gambar.
- Konten Maps dan galeri baru pending_review; reviewer memberi approve/reject/revisions_requested, alasan rejection wajib. Revisi tidak menghilangkan konten approved sampai versi baru disetujui.

## Alur publikasi
Mitra membuat draft → mengajukan → Admin wilayah/super admin review → approved publish atau returned dengan alasan. Operational status adalah pengecualian: update segera dengan audit + dapat dilaporkan wisatawan.

## Pengalaman dan navigasi
Aplikasi menampilkan menu publik saat guest; setelah login user memilih role aktif ketika multi-role. Dashboard diturunkan dari role. Semua menu role tersedia di Flutter Android+iOS. UI bahasa Indonesia; desain responsif mobile kecil/besar; empty/loading/error/permission-denied, aksesibilitas dan retry.

## Scope negatif
**Tidak membuat:** Mitra Penginapan, Mitra Transportasi, booking/reservasi, payment, checkout, refund, ticket/QR check-in, payout, Finance, Moderator Konten. Tidak boleh ada transaksi internal dari harga informatif, atau tombol 'Pesan Sekarang'.

## Data wilayah
Seluruh Provinsi Sumatera Barat; gunakan tabel referensi provinsi dan kabupaten/kota (19 administratif: 12 kabupaten + 7 kota) dengan data resmi/terverifikasi pada saat implementasi. Jangan buat data kota/kabupaten dengan mengarang. Seed DEMO destinasi diberi prefix `[DEMO]` dan flag `is_demo`.
