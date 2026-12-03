# Blueprint aktif Rancak Trip 3.0

Rancak Trip menyediakan informasi wisata Sumatera Barat, rekomendasi berbasis aturan dan perencanaan perjalanan privat. Harga destinasi dan produk bersifat informatif. Perjalanan pengguna mencakup pencarian, penyimpanan favorit, penyusunan itinerary dan pembacaan informasi yang diterbitkan pengelola.

| Aktor | Tanggung jawab dan batas akses |
|---|---|
| Tamu | Membaca katalog, peta dan editorial yang terlihat publik |
| Wisatawan | Mengelola profil, favorit, itinerary, ulasan dan pengaduan milik akun |
| Pokdarwis | Mengelola destinasi, lokasi, status operasional dan galeri organisasi sendiri |
| UMKM | Mengelola profil usaha, produk, kontak dan media organisasi sendiri |
| Super Admin | Moderasi pascapublikasi, penanganan laporan, pengaduan, editorial, ringkasan dan audit dengan MFA |

Laravel dan PostgreSQL memvalidasi sesi, peran aktif, kepemilikan dan keanggotaan pada permintaan privat. Flutter dan situs menggunakan API yang sama. Penerbitan mandiri menghasilkan salinan terbit terpisah dari draf. Akses ke dokumen dan turunan media bergantung pada visibilitas induk serta pembatasan masing-masing objek.

Rincian tersedia pada [keputusan produk](DECISIONS.md), [kontrak API](contracts/openapi.json), [kamus data](docs/03_DATABASE.md), [matriks 19 modul](docs/qa/MODULE_COMPLETION_MATRIX.md) dan [penilaian rilis](docs/release/RELEASE_READINESS_REPORT.md).
