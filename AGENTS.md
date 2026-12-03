# Mandat pengembangan Rancak Trip

Baca README, DECISIONS, ROADMAP, PROGRESS, kontrak OpenAPI dan laporan fase terkait sebelum mengubah kode. Pertahankan aplikasi Flutter Android/iOS, Laravel, PostgreSQL dan sistem desain yang sudah digunakan. Katalog mencakup seluruh Sumatera Barat. Situs dan Flutter memakai otorisasi backend yang sama.

- Kerjakan hanya fase yang diminta. Aktor saat ini adalah Tamu, Wisatawan, Pokdarwis, UMKM dan Super Admin. Satu akun dapat memiliki beberapa peran. Identitas organisasi wajib diperiksa di server.
- Onboarding dan publikasi normal dilakukan mandiri setelah validasi. Super Admin bertindak setelah publikasi dengan MFA, alasan dan audit. Isi draf bersifat privat. Pertahankan ID destinasi, histori dan blokir ketika memublikasikan revisi.
- Tautan Google Maps harus lolos validasi HTTPS dan host. Status operasional diubah manual oleh Pokdarwis. Alasan wajib untuk tutup sementara atau perawatan. Estimasi buka bersifat opsional.
- Fase media memakai JPEG/PNG/WebP hingga 10 MB atau MP4 hingga 100 MB dan 60 detik, validasi otomatis dan video tanpa autoplay. Katalog UMKM serta harga bersifat informatif.
- Lindungi data aktual dan kredensial. Batasi data fiktif pada seed pengembangan/pengujian dan beri label DEMO. Dilarang menambah pemandu, booking, pembayaran, penginapan, transportasi, Finance atau marketplace transaksional.
- Tulis migration aman, uji backend pada database terisolasi, jalankan analisis dan tes Flutter serta pemeriksaan platform yang tersedia. Catat perintah dan hasil aktual di PROGRESS dan laporan fase. Persetujuan diperlukan untuk tindakan destruktif, keputusan berisiko tinggi, biaya dan deployment.

- Untuk pekerjaan rilis, pisahkan kelulusan QA, kompilasi platform, kesiapan beta dan persetujuan produksi. Gunakan database baru untuk latihan pemulihan. Simpan artefak build dan signing di luar Git.
