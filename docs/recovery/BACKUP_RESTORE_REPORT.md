# Pencadangan dan latihan pemulihan

Jalankan dari akar proyek pada host administrasi yang memiliki akses PostgreSQL dan penyimpanan lokal. Untuk snapshot konsisten, hentikan sementara penulisan terkoordinasi pada DB dan media, termasuk worker dan scheduler, atau gunakan snapshot berversi pada titik pemulihan yang sama. Otorisasi operasi lingkungan aktif terpisah dari pengujian ini.

```sh
bash scripts/cadangkan-lokal.sh nama_database /volume/privat/media /cadangan/rancak-YYYYMMDDTHHMMSSZ
```

Skrip membuat direktori baru berizin privat, pg_dump format custom, arsip pohon media, lalu manifes SHA-256 setelah kedua operasi berhasil. Pilih lokasi di luar repositori. Lindungi cadangan menggunakan penyimpanan terenkripsi dan kontrol akses operasional. Kunci enkripsi aplikasi, kredensial DB dan identitas storage memerlukan pemulihan tersendiri dari pengelola rahasia. Durasi retensi, RPO dan RTO menunggu keputusan pemilik.

Latihan terisolasi memakai `bash scripts/test-pemulihan.sh` dengan RANCAK_COMPOSE opsional. Skrip membuat sumber dan tujuan baru, mengisi fixture sintetis, memverifikasi checksum, menjalankan pg_restore dalam satu transaksi dan memeriksa byte objek original, thumbnail dan content melalui ID media hasil restore. Seluruh 13 migration, 54 FK dan 5 destinasi cocok. Sidik isi 13 tabel relevan cocok, termasuk akun, grant, organisasi, revisi, favorit, itinerary, ulasan, profil/produk, media, pengaduan, laporan dan audit. Pemulihan basis serta media pada sampel kecil memerlukan 2.050 ms pada latihan awal dan 515 ms pada pengulangan dengan manifes yang mencakup waktu UTC. File simulasi memeriksa keutuhan byte, dan pengujian pemrosesan gambar/video terpisah memeriksa codec aktual.

Untuk restore manual gunakan basis tujuan baru, verifikasi manifest, jalankan pg_restore --single-transaction --exit-on-error, ekstrak media privat ke direktori tujuan baru, validasi FK, checksum dan URL turunan melalui aplikasi sebelum membuka akses. Jangan menimpa basis aktif. Drill lokal belum menguji replikasi bucket S3, kehilangan region, rotasi kunci atau pemulihan skala produksi.
