# Uji penerimaan pengguna

Status keseluruhan menunggu pelaksanaan serta persetujuan pemilik. Gunakan staging HTTPS, data DEMO, dua organisasi independen dan akun setiap aktor. Untuk setiap baris catat versi, perangkat, tanggal, penguji, hasil aktual, bukti tersanitasi, nomor temuan dan keputusan. Jangan merekam kata sandi, OTP, token atau isi pengaduan pribadi.

| ID/pelaku | Langkah | Hasil yang diharapkan |
|---|---|---|
| U01 Tamu | Cari wilayah, buka detail, peta, acara dan FAQ; putuskan lalu sambungkan jaringan | Hanya konten terbit tampil, tautan lokasi valid, percobaan ulang memulihkan halaman |
| U02 Wisatawan | Daftar, verifikasi email, masuk ulang, simpan favorit dan itinerary dua hari | Sesi dipulihkan dan perjalanan tetap privat setelah aplikasi dibuka kembali |
| U03 Wisatawan | Ulas destinasi, ubah rating, ajukan laporan dan tiket bantuan | Rating berubah, laporan dapat ditelusuri dan akun kedua tidak bisa membaca tiket |
| U04 Pokdarwis | Daftarkan organisasi, unggah media, ubah draf, terbitkan, perbarui status | Draf tetap privat; publikasi mandiri tampil dengan status manual terbaru |
| U05 UMKM | Terbitkan profil dan produk, buka kontak, periksa statistik | Hanya data organisasi sendiri muncul, klik menambah metrik dan informasi harga terlihat |
| U06 Super Admin | Aktifkan peran dengan MFA, periksa laporan, sembunyikan/pulihkan konten, selesaikan pengaduan | Konten/URL langsung mengikuti status, audit mencatat alasan, pelapor terlindungi |
| U07 Editor admin | Simpan acara WIB sebagai draf lalu terbitkan, tunda, arsipkan; ulangi untuk berita dan budaya | Konten publik mengikuti versi terbit dan perubahan waktu/status |
| U08 Lintas platform | Ulangi login, galeri, pembacaan dengan pembaca layar, fokus keyboard, pembesaran teks dan logout | Alur utama dapat diselesaikan dan sesi privat berakhir |
| U09 Operator | Cadangkan fixture, pulihkan ke tujuan terpisah, cocokkan data dan media | Sidik data dan berkas sama; objek yang dibatasi tetap privat |

Kriteria penerimaan adalah hasil aktual sesuai harapan atau pengecualian tertulis yang disetujui pemilik dengan dampaknya. Sediakan kolom keputusan per platform dan nama penanggung jawab dalam catatan UAT privat. Tidak ada tanda tangan penerimaan yang diperoleh pada pengujian cloud ini.
