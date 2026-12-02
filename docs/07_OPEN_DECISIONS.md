# Keputusan final, default aman, dan hal yang bisa ditunda

**Acuan aktif sejak 2 Desember 2026.** Ikuti [keputusan produk](../DECISIONS.md), [kontrak API](../contracts/openapi.json), [entitas dan alur penerbitan](handoff/PHASE_03.md) dan [peta jalan](../ROADMAP.md). Pokdarwis menerbitkan sendiri. Super Admin memoderasi setelah terbit. Peran aktif mencakup Wisatawan, Pokdarwis, UMKM dan Super Admin.

## Catatan rancangan awal (historis)

## FINAL (sudah ditetapkan pengguna)
- Greenfield progress NOL; Flutter Android **dan** iOS; Laravel API; dashboard semua role pada mobile Flutter; seluruh Sumatera Barat; data DEMO + input admin; persetujuan admin untuk konten penting.
- Penghapusan reservasi/booking/transaksi, penginapan, transportasi, Finance, Moderator Konten.
- Google Maps link Pokdarwis; foto+video pendek, status manual 3 pilihan.

## DEFAULT IMPLEMENTASI (boleh disesuaikan Codex dengan alasan tercatat)
- Database PostgreSQL, API `/api/v1`, Laravel Sanctum, Flutter go_router, Riverpod, Dio, secure storage, Material 3, Bahasa Indonesia.
- Akun email+password, reset lewat email (dev mail sink); Super Admin akun dev hanya dibuat aman di local/test menggunakan env. Tidak memakai Google OAuth/SMS OTP di MVP.
- Multi-role: satu akun dapat punya beberapa peran, aktor memilih peran aktif. Pokdarwis dan Admin dapat memegang assignment di banyak tenant/wilayah bila izin.
- Admin Wilayah punya satu atau lebih region assignments; hanya entitas dalam wilayah tersebut.
- Tempat/media demo harus jelas DEMO; jangan membuat ulasan palsu yang terlihat seperti pengalaman asli.
- Foto <=10MB, video MP4 <=100MB dan <=60s. Batas dapat dikonfigurasi.
- Status manual langsung tayang + audit; link Maps, media, perubahan utama published butuh review.
- Simpan waktu UTC dalam DB, format waktu di mobile dalam timezone perangkat (default Asia/Jakarta).
- App name Rancak Trip; logo dan brand color placeholder mudah diganti; tidak menghalangi build.

## SEBELUM RELEASE PUBLIK (tidak menghalangi fase 1)
- Domain/backend hosting, email provider, storage S3, Apple Developer/Google Play Console, app signing, push credentials, privacy/legal docs, logo final, data destinasi resmi, moderation SOP, escalation support, backup monitoring.
- Mac/Xcode diperlukan untuk build iOS final; jika dev hanya di Windows, validasi Android dulu sambil tetap membuat dan menjaga direktori iOS.

## Change management
Jika ada keputusan produk baru yang bertentangan dengan FINAL, minta user approval. Implementasikan fitur opsional hanya pada fase yang sesuai. Jangan mengganti dashboard mobile dengan web karena alasan kenyamanan developer.

## Keputusan implementasi Fase 2

- Flutter memakai token Sanctum dengan masa berlaku delapan jam dan pembaruan
  dengan sandi. Situs Wisatawan memakai Laravel Blade dan sesi cookie pada origin
  yang sama. Kedua klien memakai aturan otorisasi server yang sama.
- Super Admin wajib memakai TOTP segar. Akun dengan grant lama memerlukan
  peninjauan status persetujuan sebelum aktivasinya tersedia.
- Itinerary privat secara bawaan. Perubahan agregat dikunci dan diberi versi.
  Jadwal mengikuti WIB dan estimasi hanya memakai harga yang diketahui.
- Spesifikasi Fase 2 mengecualikan fitur pemandu. Referensi historis dan data
  Fase 1 dipertahankan tanpa menambah akses pemandu.
