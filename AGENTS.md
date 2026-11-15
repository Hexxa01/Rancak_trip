# AGENTS.md — mandat Codex untuk Rancak Trip

**Baca sebelum mengubah kode:** `README_MULAI_DI_SINI.md`, `docs/01_PRD.md`, `docs/02_ARCHITECTURE.md`, `docs/03_DATABASE.md`, `docs/04_API.md`, `docs/05_SECURITY_QA.md`, `docs/06_UX_ROLE.md`, `docs/07_OPEN_DECISIONS.md`, `docs/08_PHASES.md`.

## P0 — larangan dan keputusan permanen
- Greenfield: mulai dari source code nol. Scaffold `apps/mobile` (Flutter untuk Android+iOS) dan `services/api` (Laravel). Jangan hanya membuat rencana.
- Semua dashboard role **ada di aplikasi mobile Flutter**. Jangan membuat portal admin web sebagai pengganti, meskipun Laravel menyuplai API.
- Cakupan data seluruh Sumatera Barat, model wilayah kabupaten/kota dan constraint penugasan admin per wilayah.
- Akses publik: Tamu (anonymous). Role terautentikasi: Wisatawan, Pokdarwis, Mitra UMKM, Pemandu Wisata, Operator CS, Admin Wilayah, Super Admin, Auditor. Multi-role dengan role aktif, scoped RBAC backend.
- HARUS menghilangkan booking, reservasi, checkout, payment gateway, e-ticket/QR checkin, refund, settlement/payout, penginapan, transportasi, Finance, Moderator Konten. Jangan membuat endpoint, tabel, tombol, layar ataupun migration fitur ini.
- Harga katalog jasa/produk bersifat informatif dan bukan pemesanan. Tidak menulis ulasan `verified visit` tanpa mekanisme sah.
- Link Google Maps: HTTPS host/path allowlist; simpan satu URL per destinasi, perubahan penting wajib approval. Tampilkan setelah approved dan published.
- Foto JPEG/PNG/WebP <=10 MB, video MP4 <=100 MB dan <=60 s; ukuran/durasi configurable. Admin approve; only approved media is public; default no autoplay.
- Status operasional OPEN/TEMPORARILY_CLOSED/UNDER_MAINTENANCE dipilih manual Pokdarwis, alasan wajib untuk dua status terakhir; estimated_reopen_at opsional; update segera berlaku, histori, waktu, aktor, bukan real-time otomatis.
- Konten yang sedang direvisi tidak boleh menghapus versi approved yang masih ditampilkan. Approval konten penting di Admin Wilayah/Super Admin.
- Gunakan data seed DEMO fiktif (jelas bukan tempat asli) secara deterministik; admin bisa CRUD data. Jangan menempel API key/secret di repo, log, atau prompt.

## Cara kerja per fase
1. Kerjakan fase yang **secara eksplisit** diminta saja. Pada prompt pertama langsung scaffold+implementasi fase 1, bukan audit lama.
2. Lakukan perubahan kecil, tulis migrasi, seed, API, layar Flutter, unit/feature/widget tests yang relevan dalam setiap fase.
3. Jangan mengklaim test atau build sukses tanpa output nyata. Catat keterbatasan toolchain. iOS build butuh macOS/Xcode; siapkan konfigurasi proyek iOS walau tidak dapat build pada Linux/Windows.
4. Dokumentasikan command instalasi/run Android/iOS/api/seed dan `PROGRESS.md` dengan tanda DONE/PARTIAL/BLOCKED.
5. Cek RBAC dan scope di backend; larangan hanya di UI tidak cukup; auditor baca-saja. Catat audit untuk aksi administratif/kritis.
6. Jangan lakukan deploy, migrasi destruktif nonlokal, pengiriman email/WA nyata, atau akses API eksternal berbayar tanpa persetujuan.
7. Jika keputusan kecil belum tersedia pilih default sederhana dan dokumentasikan; jika berdampak privasi/keamanan/biaya tulis blocker lalu teruskan pekerjaan yang tidak bergantung.
8. `reference/` menunjukkan ide produk 2.2; keputusan terbaru dalam README/AGENTS/docs mengesampingkan usulan lama seperti dashboard web.

## Definition of Done fase
Kode source benar-benar dibuat; menjalankan minimal tes backend dan analisis/test Flutter jika toolchain tersedia; dokumentasi .env.example, migration+seed, endpoint+UI, error/loading/empty states, bukti test aktual, changelog/progress, tanpa fitur terlarang.
