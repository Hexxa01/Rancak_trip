# Fase 1 — fondasi runnable

Sumber final: keputusan pengguna dan paket v3 (AGENTS, README, docs, modules,
prompt fase 1). Referensi v2.2 DOCX dan sebelas diagram telah dibaca; usulan
portal web/roadmap lamanya tidak dipakai.

1. Scaffold Laravel 12 / PHP >=8.3 dan Flutter stable Android+iOS.
2. PostgreSQL: master provinsi/wilayah, role assignment, organisasi, kategori,
   fasilitas, destinasi, jam buka. Seed deterministik DEMO tanpa akun/password.
3. API read-only v1: health database, master data, katalog published terpaginasikan,
   filter tervalidasi, detail. Tidak ada mutasi publik atau implementasi fase 2–6.
4. Flutter: Material 3 Bahasa Indonesia, home/explore/detail dan shell semua role.
   Shell adalah pratinjau struktur, bukan autentikasi atau izin administratif.
5. Validasi PostgreSQL nyata, test API/Flutter, analyze, coba build Android;
   catat batas Android/iOS dan bukti aktual. Dokumentasi run dan progress.

Keputusan detail dan provenance data: docs/ARCHITECTURE_DECISIONS_IMPLEMENTED.md.
Berhenti setelah fase 1 untuk review pengguna.
