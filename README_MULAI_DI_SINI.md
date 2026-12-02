# RANCAK TRIP — CODEX BUILD KIT v3.0 (START FROM ZERO)

**Acuan aktif sejak 2 Desember 2026.** Ikuti [keputusan produk](DECISIONS.md), [kontrak API](contracts/openapi.json), [entitas dan alur penerbitan](docs/handoff/PHASE_03.md) dan [peta jalan](ROADMAP.md). Pokdarwis menerbitkan sendiri. Super Admin memoderasi setelah terbit. Peran aktif mencakup Wisatawan, Pokdarwis, UMKM dan Super Admin.

## Catatan rancangan awal (historis)

**Status kode saat paket dibuat: NOL.** Paket ini bukan source code aplikasi yang sudah berfungsi; paket ini adalah instruksi lengkap agar Codex membuat source code Flutter + Laravel dari repository kosong.

## Keputusan final pengguna (16 Nov 2026)
1. Android **dan** iOS dari **satu proyek Flutter**.
2. Backend REST API **Laravel**, database **PostgreSQL** (PostGIS hanya jika diperlukan di tahap lanjutan).
3. Dashboard **Pokdarwis, UMKM, Pemandu, Operator CS, Admin Wilayah, Super Admin, dan Auditor tersedia DI APLIKASI FLUTTER**, dengan navigasi sesuai role. **Jangan menggantinya dengan dashboard web saja.**
4. Lokasi cakupan data seluruh **Provinsi Sumatera Barat** (kabupaten/kota); pilot boleh menggunakan data demo lintas wilayah.
5. Data awal adalah **seed demo jelas berlabel DEMO** + input data oleh admin; tidak mengarang fakta wisata asli.
6. Konten penting (foto/video, tautan Maps, informasi utama) perlu persetujuan Admin Wilayah/Super Admin; perubahan status operasional segera berlaku dengan audit.
7. Tidak ada fitur booking, reservasi, checkout, pembayaran, QR tiket/check-in, refund, payout, penginapan, transportasi, Finance maupun role Moderator Konten.
8. Status proyek: **greenfield / mulai dari nol**. Jangan lakukan fase audit existing repository seolah source code sudah tersedia.

## Langkah yang dilakukan pengguna
1. Buat repository Git kosong, clone/open di Codex dan ekstrak **isi ZIP ini ke root repository** sehingga `AGENTS.md` berada di root.
2. Buka `PROMPT_PERTAMA_CODEX.md`, salin seluruh teks ke Codex. Codex harus langsung mengerjakan **Fase 1 — fondasi runnable**, bukan sekadar menyusun rencana.
3. Minta Codex menyelesaikan **satu fase**, menjalankan test yang dapat dilakukan di lingkungan tersedia, dan memberikan panduan run; review hasil di emulator/perangkat.
4. Ketika fase diterima, salin instruksi pada `prompts/02_*.md` dan seterusnya. Jangan meminta semua fase dibuat dalam satu respons/commit.
5. Setelah tiap fase, baca `PROGRESS.md` dan bukti uji, lalu lanjutkan fase berikutnya.

## Susunan referensi
- `AGENTS.md`: aturan tetap untuk Codex.
- `docs/`: kebutuhan produk, desain arsitektur, model data, API, keamanan, UI/UX, keputusan.
- `modules/`: detail modul dan acceptance criteria.
- `prompts/`: instruksi kode per fase.
- `contracts/`: contoh skema JSON.
- `reference/`: laporan v2.2 dan flowchart sumber.

## Perbedaan dari paket sebelumnya
Paket sebelumnya masih mengusulkan **dashboard admin web** dan pengembangan **Android-first**, serta menekankan audit repo existing. Itu TIDAK BERLAKU untuk paket ini. Paket ini mengikat implementasi Flutter Android+iOS dengan dashboard di mobile dan source code dimulai dari nol.

## Batas validasi
Paket ini belum membuktikan aplikasi berjalan. Codex harus benar-benar membuat kode, menginstal dependency, menjalankan migrasi/test/build bila toolchain tersedia; tidak boleh mengklaim iOS build berhasil bila tidak tersedia macOS/Xcode. Semua keputusan tambahan diberi label ASSUMPTION dalam `docs/07_OPEN_DECISIONS.md`.
