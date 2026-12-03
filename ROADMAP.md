# Peta jalan Rancak Trip

| Fase | Cakupan |
| --- | --- |
| 1 | Fondasi Laravel, PostgreSQL, Flutter, wilayah dan katalog publik |
| 2 | Autentikasi, MFA Super Admin, pilihan peran, favorit, itinerary dan rekomendasi |
| 3 | Onboarding Pokdarwis mandiri, revisi destinasi, penerbitan pemilik, lokasi, status operasional, moderasi setelah terbit dan notifikasi terkait |
| 4 | Unggah media privat, validasi tipe dan ukuran, thumbnail, pemrosesan video, status siap/gagal, publikasi pemilik. Onboarding mandiri UMKM, aktivasi otomatis, profil dan katalog informatif dengan moderasi setelah terbit |
| 5 | Dashboard Super Admin, pengguna, organisasi, laporan, pengaduan, ulasan, moderasi, notifikasi, analitik, acara, berita, budaya dan audit |
| 6 | Uji perangkat dan keamanan, aksesibilitas, kinerja, pemulihan cadangan, kesiapan rilis dan UAT |

Setiap fase memerlukan permintaan tersendiri. Akun mitra yang memenuhi persyaratan dapat menerbitkan konten sendiri. Penangguhan organisasi dan pembatasan konten tetap berlaku setelah perubahan pemilik.

Rincian implementasi media dan katalog UMKM terdapat pada [serah terima Fase 4](docs/handoff/PHASE_04.md). Status pengujian dicatat terpisah dari publikasi Git. Implementasi dan hasil pengujian Fase 5 dicatat pada [laporan ekosistem publik](docs/test-reports/PHASE_05.md). Fase 6 tetap terjadwal.

Fase 6 telah menjalani QA lokal, pemulihan, audit dependensi dan kompilasi Android. Pekerjaan tersisa meliputi staging, distribusi Android, build/uji iOS, pengujian perangkat dan persetujuan UAT. [Gerbang per platform](docs/release/RELEASE_READINESS_REPORT.md).
