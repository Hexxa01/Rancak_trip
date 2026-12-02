# Sistem desain Rancak Trip

**Acuan aktif sejak 2 Desember 2026.** Ikuti [keputusan produk](../DECISIONS.md), [kontrak API](../contracts/openapi.json), [entitas dan alur penerbitan](handoff/PHASE_03.md) dan [peta jalan](../ROADMAP.md). Pokdarwis menerbitkan sendiri. Super Admin memoderasi setelah terbit. Peran aktif mencakup Wisatawan, Pokdarwis, UMKM dan Super Admin.

## Catatan rancangan awal (historis)

**Modern Minangkabau Tourism** memakai permukaan krem, hijau hutan, aksen emas,
dan tipografi Plus Jakarta Sans. Garis yang terinspirasi bentuk gonjong hanya
muncul pada kartu pembuka Beranda. Katalog menggunakan simbol kategori dan
penanda DEMO agar data fiktif tetap mudah dikenali.

## Audit Fase 1

Audit mencakup seluruh rute Flutter dan keadaan asinkron yang tersedia.

| Tampilan | Temuan awal | Penerapan tahap UI/UX |
| --- | --- | --- |
| Beranda Tamu | Warna hijau lama, pengantar dan navigasi ditata per layar. | Kartu hijau bergaris gonjong, tombol emas, penanda Tamu dan DEMO, navigasi bersama. |
| Jelajah | Pencarian, filter, kartu dan navigasi ditulis langsung di layar. | Komponen form dan kartu bersama, pembeda kategori dan status, pesan hasil kosong dan coba lagi. |
| Detail | Status dalam teks tebal, jarak tiap bagian ditentukan tersendiri. | Hierarki judul, tag status dengan ikon dan label, jarak standar, tombol Maps bersama, penanda DEMO dan galeri kosong. |
| Pemilih pratinjau | Daftar peran tanpa pembeda visual. | Kartu dengan ikon per peran dan indikator arah. |
| Delapan dashboard | Kerangka dengan ikon gembok yang sama. | Ikon per peran, pemberitahuan pratinjau dan daftar bagian terkunci. Auditor tetap berorientasi baca saja. |
| Akses ditolak, rute dan ID tidak valid, data gagal dimuat | Panel pesan berbagi tata letak dasar. | Ikon semantik, kontras yang jelas, dan pengumuman perubahan keadaan untuk pembaca layar. |

## Token

| Token | Nilai | Penggunaan |
| --- | --- | --- |
| Utama | `#176B4D` | Tombol utama, indikator aktif, kartu pembuka |
| Latar | `#F7F4EC` | Latar layar |
| Aksen | `#D9A441` | Garis gonjong dan tombol pembuka dengan teks gelap |
| Teks | `#22312D` | Judul dan isi |
| Permukaan / garis | `#FFFDF7` / `#DADDD1` | Kartu, kolom input, navigasi |
| Teks sekunder | `#52615B` | Wilayah, keterangan, garis tepi input |
| Warna status | Hijau, merah, emas muda | Buka, Tutup Sementara, Dalam Perawatan, masing-masing dengan ikon dan label |

Material 3 mengikuti tema terang. Plus Jakarta Sans 400, 500, 600, dan 700
dibundel untuk pemakaian tanpa jaringan. Judul pembuka 34sp, judul halaman
konten 28sp, judul bagian 20sp. Ukuran mengikuti preferensi skala teks sistem.
Sumber huruf dan lisensi tersedia di [direktori aset](../apps/mobile/assets/fonts/).
Panduan kontras untuk perluasan komponen adalah WCAG AA, minimal 4,5:1 untuk
teks normal. Gunakan teks gelap pada aksen emas.

Jarak 4, 8, 12, 16, 24, dan 32dp. Radius kontrol 12dp, kartu 20dp, kartu pembuka
28dp, dan tag berbentuk pil. Kontrol interaktif mengikuti target minimal 48dp.
Ikon dari Material Icons dipusatkan menurut makna; ikon tanpa label visual
pada kontrol harus memiliki keterangan aksesibilitas.

## Komponen dan pola responsif

| Komponen | Pemakaian |
| --- | --- |
| `RancakButton` | Aksi utama atau sekunder, label dapat membungkus, ikon opsional |
| `RancakSearchField`, `RancakSelect` | Pencarian lewat tombol atau papan ketik, pilihan filter Material 3 |
| `RancakTag`, `OperationalStatus` | Identitas DEMO, kategori dan status manual dengan label serta ikon |
| `DestinationCard` | Kategori, nama, wilayah, ringkasan dan status dalam satu area ketuk |
| `LoadingPanel`, `MessagePanel`, `EmptyPanel` | Memuat, kegagalan dengan coba lagi, pesan informasi, dan keadaan kosong |
| `RancakPageList`, `GuestNavigation` | Area aman, konten dapat digulir, dan navigasi Beranda/Jelajah |

Konten berkolom tunggal dengan sela tepi 16dp di bawah 600dp dan 24dp mulai
600dp. Lebar isi dibatasi 760dp dan dipusatkan pada layar lebar. Kartu dan
kontrol bertambah tinggi saat teks membungkus. Jelajah mempertahankan susunan
vertikal agar bisa digulir dengan papan ketik terbuka. Detail mempertahankan
area aman bawah dan menempatkan tombol Maps setelah alamat jika tautan tersedia
sesuai aturan Fase 1. Pengujian widget mencakup ukuran logis 320×568, 360×800,
844×390, dan 1024×768. Pemeriksaan Android dan iOS pada perangkat tetap diperlukan.

## Struktur navigasi per peran

Tamu melihat **Beranda → Jelajah → Detail**. Pratinjau Fase 1 hanya tersedia
dalam mode debug. Untuk tahap selanjutnya, Wisatawan memakai navigasi bawah,
sedangkan peran pengelola memakai menu ruang kerja yang dapat digulir.
Pemilih peran berada pada profil atau bagian atas ruang kerja dan menampilkan
peran yang diberikan server. Setiap ruang kerja menampilkan peran aktif dan
cakupan yang berlaku. Hak akses sumber daya tetap diperiksa oleh server.

| Peran | Pintu masuk dan tujuan navigasi yang dirancang | Cakupan |
| --- | --- | --- |
| Wisatawan | Beranda · Jelajah · Favorit · Itinerary · Profil → Ganti peran, Bantuan | Favorit dan itinerary milik akun |
| Pokdarwis | Ringkasan → Destinasi Saya → Info, Lokasi, Jam, Fasilitas, Status, Galeri → Riwayat Pengajuan | Organisasi dan wilayah yang ditugaskan |
| Mitra UMKM | Ringkasan → Profil Usaha → Katalog Informasi → Riwayat Pengajuan | Usaha milik organisasi |
| Pemandu Wisata | Ringkasan → Profil Pemandu → Informasi Jasa → Riwayat Pengajuan | Profil dan jasa milik organisasi |
| Operator CS | Antrean Bantuan → Detail Percakapan → Balas atau Eskalasi | Kasus sesuai penugasan |
| Admin Wilayah | Ringkasan Wilayah → Antrean Review → Destinasi, Organisasi, Laporan Konten | Wilayah yang ditugaskan |
| Super Admin | Ringkasan → Master Data, Akun dan Peran, Antrean Review, Audit, Status Cadangan | Seluruh wilayah sesuai kewenangan |
| Auditor | Ringkasan → Catatan Audit → Detail Audit, Laporan Ringkas | Akses baca saja |

## Rancangan halaman untuk tahap berikutnya

Rancangan berikut menjadi acuan implementasi masing-masing fase.

| Fase / halaman | Susunan utama | Keadaan dan aturan interaksi |
| --- | --- | --- |
| 2 · Masuk, Daftar, Atur Ulang Sandi | Judul, input berlabel, pesan per kolom, tombol kirim, tautan kembali | Tampilan sedang memproses, pesan kesalahan aman, konfirmasi permintaan reset, fokus ke input bermasalah |
| 2 · Profil dan Ganti Peran | Ringkasan akun, pilihan peran aktif, konfirmasi pindah, keluar | Tampilkan peran yang diberikan server; arahkan kembali ke ruang kerja saat peran berubah |
| 2 · Favorit dan Itinerary | Daftar favorit menggunakan kartu destinasi; itinerary berisi hari, urutan destinasi, catatan | Kosong dengan ajakan ke Jelajah; itinerary privat secara bawaan, kendali pencabutan tautan jika berbagi diaktifkan |
| 3 · Onboarding Pokdarwis dan editor destinasi | Form identitas dan wilayah, daftar destinasi, editor berbagian, pratinjau, kirim tinjauan | Pisahkan draf dan versi terbit; pengajuan Maps menampilkan validasi HTTPS dan status tinjauan |
| 3 · Status dan riwayat | Tiga pilihan status, alasan, estimasi opsional, konfirmasi, riwayat waktu dan pelaku | Alasan wajib saat tutup/perawatan; beri tahu bahwa perubahan manual langsung tayang; estimasi tidak mengubah status otomatis |
| 3 · Tinjauan wilayah | Antrean berfilter, perbandingan versi publik dan revisi, keputusan dan alasan | Tampilkan cakupan wilayah; pertahankan versi terbit selama tinjauan |
| 4 · Galeri dan unggah | Galeri publik, thumbnail, pemilih berkas, foto sampul, keterangan dan teks alternatif | Status unggah, pemrosesan, tinjauan, revisi; video diputar atas tindakan pengguna; foto hingga 10 MB, MP4 hingga 100 MB dan 60 detik sesuai konfigurasi |
| 4 · Direktori dan ruang kerja mitra | Daftar/detail UMKM dan pemandu, editor profil dan katalog, area, bahasa dan informasi jasa | Harga sebagai informasi; tampilkan status pengajuan dan alasan revisi |
| 5 · Ulasan, laporan dan bantuan | Rating dan komentar, formulir laporan, daftar kasus, percakapan dan eskalasi | Ulasan tanpa penanda kunjungan terverifikasi; status kasus dan konfirmasi pengiriman |
| 5 · Administrasi dan audit | Antrean persetujuan, laporan, master data, akun/peran, log dan detail audit | Kebijakan menurut cakupan; keputusan beralasan; Auditor hanya melihat dan memfilter |
| 6 · Kondisi rilis | Tampilan koneksi terbatas, pemulihan kesalahan, konten yang masih dapat diakses | Cek skala teks, TalkBack, VoiceOver, rotasi, papan ketik, jaringan lambat dan pengalihan Maps |

Untuk komponen publikasi, gunakan label berbahasa Indonesia untuk Draf,
Menunggu Tinjauan, Disetujui, Ditolak, Terbit, dan Diarsipkan. Tampilkan
permintaan revisi beserta alasannya jika tersedia. Gunakan pola fokus dan
pesan yang sama pada formulir, serta izinkan pengguna mencoba ulang tanpa
menghapus isian yang masih valid.

## Panduan pemeriksaan visual

- Buka Beranda dan periksa kontras tombol emas serta keterbacaan penanda DEMO.
- Di Jelajah, gunakan papan ketik dan tombol Cari, lalu gabungkan filter dan coba paginasi.
- Di Detail, periksa status, alasan, waktu pembaruan, jam, fasilitas, dan keterlihatan tombol Maps sesuai data.
- Di mode debug, buka delapan pratinjau dan periksa label peran serta bagian yang terkunci.
- Ulangi pada Android dan iOS dengan teks besar, rotasi layar, dan pembaca layar.
