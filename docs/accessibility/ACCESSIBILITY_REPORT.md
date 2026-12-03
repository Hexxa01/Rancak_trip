# Aksesibilitas, responsivitas dan pemulihan koneksi

Chromium menjalankan alur pengguna dengan ukuran viewport 320, 390, 768 dan 1280 piksel. Pengguna mengaktifkan Eksplorasi memakai Enter. Judul halaman menjadi fokus setelah pemuatan daftar. Seluruh ukuran lulus pemeriksaan lebar dokumen dan atribut bahasa Indonesia. Ketika jaringan diputus, halaman menampilkan tombol Coba lagi. Setelah jaringan dipulihkan, tombol tersebut berhasil memuat data dan fokus judul kembali tersedia. Ulangi dengan `python scripts/test-kesiapan-situs.py` terhadap server pengembangan lokal.

Audit tambahan menggunakan axe-core 4.10.3, Chromium lebar 390, aturan wcag2a, wcag2aa dan wcag21aa. Beranda lulus 18 aturan yang berlaku, eksplorasi 21 dan masuk 21. Ketiga halaman menghasilkan nol pelanggaran dan nol pemeriksaan tidak konklusif. Pengujian dilakukan pada konten yang tampil saat pengukuran. Dua perubahan situs memperbaiki konteks fokus serta visibilitas garis fokus. Tes Flutter meliputi komponen loading, empty, error dan pemulihan sesi setelah galat jaringan.

Pengujian tersebut belum mencakup seluruh halaman privat, TalkBack, VoiceOver, pembesaran teks sistem pada perangkat, input sakelar, orientasi fisik atau evaluasi pengguna penyandang disabilitas. Selesaikan skenario ini saat perangkat dan penguji tersedia.

Pada Flutter, tes widget tambahan membuka beranda selebar 320 piksel logis dengan skala teks 200%, menemukan label bantuan, menggulir ke tombol Jelajahi destinasi dan mengaktifkannya. Halaman eksplorasi tampil tanpa pengecualian Flutter. Pengulangan lengkap pada 4 Desember 2026 WIB lulus.
