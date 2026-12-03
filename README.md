# Rancak Trip

Katalog wisata Sumatera Barat dan perencana perjalanan. Aplikasi memakai
Flutter, Laravel dan PostgreSQL.

- [Panduan menjalankan Fase 1 dan lingkungan pengembangan](README_RUN.md)
- [Catatan progres](PROGRESS.md)
- [Sistem desain](docs/UI_UX_DESIGN_SYSTEM.md)
- [Panduan autentikasi dan fitur Wisatawan Fase 2](docs/handoff/PHASE_02.md)
- [Kontrak API](contracts/openapi.json)

- [Pengelolaan Pokdarwis dan moderasi Fase 3](docs/handoff/PHASE_03.md)
- [Keputusan produk](DECISIONS.md) dan [peta jalan](ROADMAP.md)

## Media dan katalog UMKM

Pengelola destinasi dan UMKM dapat mengunggah foto atau MP4, memeriksa hasil pemrosesan, menyusun galeri dan menerbitkan revisi mandiri. Tamu dapat menjelajahi usaha serta produk dari situs dan Flutter. Petunjuk menjalankan pekerja FFmpeg, konfigurasi penyimpanan privat dan pemeriksaan perangkat tersedia dalam [serah terima Fase 4](docs/handoff/PHASE_04.md) dan [laporan uji](docs/test-reports/PHASE_04.md).

## Administrasi dan ekosistem publik

Halaman Informasi dan bantuan memuat acara, berita, budaya dan FAQ. Wisatawan dapat mengulas destinasi dan mengikuti pengaduan pribadi. Pengelola mitra dapat melihat aktivitas organisasi. Super Admin menangani laporan setelah publikasi pada dasbor dengan MFA. [Serah terima Fase 5](docs/handoff/PHASE_05.md) · [Hasil uji dan matriks modul](docs/test-reports/PHASE_05.md)

## QA dan kesiapan rilis

Lihat [status setiap gerbang](docs/release/RELEASE_READINESS_REPORT.md), [serah terima Fase 6](docs/handoff/PHASE_06.md), [hasil pengujian](docs/test-reports/PHASE_06.md), [panduan per peran](docs/user-guide/PANDUAN.md) dan [skenario UAT](docs/uat/UAT_TEST_CASES.md). Untuk menjalankan drill lokal gunakan skrip test-pemulihan.sh dan test-konkurensi.sh dari direktori scripts.
