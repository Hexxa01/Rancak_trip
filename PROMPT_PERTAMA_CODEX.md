Saya meminta kamu MEMBANGUN aplikasi Rancak Trip DARI NOL di repository ini (belum ada source code implementasi).

BACA seluruh `AGENTS.md`, `README_MULAI_DI_SINI.md`, dokumen dalam `docs/`, `modules/`, serta `reference/` sebelum menulis kode. Jadikan instruksi terbaru dalam paket ini sebagai acuan final ketika referensi lama berbeda.

KEPUTUSAN WAJIB:
- Flutter untuk **Android dan iOS** dengan satu codebase, Laravel REST API, PostgreSQL.
- Dashboard setiap role termasuk Pokdarwis dan Admin berada dalam **aplikasi Flutter mobile**, bukan web saja.
- Wilayah: seluruh Sumatera Barat. Data awal hanya seed DEMO + CRUD input Admin.
- Konten penting wajib admin review; status operasional Pokdarwis langsung terbit disertai audit.
- Tidak ada reservasi, booking, keuangan/pembayaran, penginapan, transportasi, Finance atau Moderator Konten.

**LANGSUNG KERJAKAN FASE 1** sesuai `prompts/01_FONDASI_RUNNABLE.md`. Jangan berhenti pada rencana dan jangan membangun fase 2–6 sekaligus. Buat monorepo `apps/mobile/` dan `services/api/` dengan source code nyata, database migrations/seeds, Flutter routes dan UI dasar, API yang berjalan, dan automated tests. Boleh menulis rencana singkat untuk fase ini dalam `IMPLEMENTATION_PLAN.md`, tetapi harus lanjut mengimplementasikannya dalam tugas sekarang.

Jika toolchain/container tidak tersedia, buat seluruh file implementasi yang memungkinkan, lalu tulis dengan jelas bagian yang belum bisa dijalankan — jangan mengarang hasil pengujian. Pada akhir fase berikan perintah setup/run, daftar file yang berubah, output test yang benar-benar dijalankan, pekerjaan tertunda, dan pembaruan `PROGRESS.md`. BERHENTI setelah fase 1 untuk review saya.
