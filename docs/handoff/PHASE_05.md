# Serah terima Fase 5

## Menjalankan dan memeriksa

Gunakan lingkungan Fase 4 dengan PostgreSQL, Laravel, antrean email dan pekerja media FFmpeg. Dari akar repositori jalankan perintah berikut pada basis data pengembangan yang telah dicadangkan.

```sh
docker compose --env-file services/api/.env up -d db api media-worker
docker compose --env-file services/api/.env exec api php artisan migrate
```

Buka situs di `/wisata`. Untuk emulator Android, dari `apps/mobile` jalankan `flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1`. Pada iOS Simulator gunakan alamat API yang terjangkau simulator. Tidak ada kunci layanan eksternal atau paket baru untuk ekosistem ini. Kontak bantuan bersifat opsional dan diatur di dasbor. Gunakan MFA yang terdaftar untuk mengaktifkan peran Super Admin.

## Peran dan perjalanan pengguna

| Pelaku | Akses |
|---|---|
| Tamu | Katalog dan rating, ulasan publik, acara, berita, budaya, FAQ dan kontak. |
| Wisatawan | Ulasan sendiri, pelaporan, pengaduan privat, notifikasi, favorit dan itinerary. |
| Pokdarwis dan UMKM | Pengelolaan mandiri aset organisasi, informasi publik, pelaporan dan pengaduan serta statistik organisasi yang diizinkan. |
| Super Admin | Pemeriksaan pascapublikasi, pengelolaan akun, master, CMS, pengaduan, analitik dan audit. Situs menyediakan dasbor lengkap. Flutter menyediakan ringkasan dan tindakan pemeriksaan. |

Aktivasi mitra dan penerbitan normal berlangsung mandiri. Sistem menggunakan lima aktor di atas. Pemandu, Admin Wilayah, Auditor, petugas CS tersendiri dan transaksi berada di luar produk aktif.

## Ulasan, pelaporan dan moderasi

Wisatawan terverifikasi dapat menyimpan satu ulasan per destinasi terbit. Pemilik dan anggota aktif Pokdarwis dilarang mengulas destinasi organisasi sendiri meskipun beralih peran. Publikasi ulasan berjalan langsung. Kunjungan wisatawan tidak diverifikasi. Rating dihitung dari ulasan terlihat dengan rata-rata aritmetika dan dibulatkan dua desimal pada respons. Jumlah nol menghasilkan rata-rata null. Rekomendasi menerapkan filter operasional dan anggaran yang sudah ada, lalu mengurutkan rating menurun, nama dan ID. Destinasi tanpa rating berada di belakang destinasi yang telah diulas.

Laporan menghimpun bukti pengguna pada satu kasus aktif per objek. Setiap pelapor dapat melapor sekali dalam kasus tersebut. Pengajuan tidak mengubah visibilitas. Pemeriksaan atau catatan membawa kasus dari open ke under_review. Hide dan restore mengubah pembatasan objek. Resolve dan dismiss menutup kasus. Catatan pemeriksa bersifat internal; alasan penutupan terlihat oleh pelapor. Jangan mencantumkan data pribadi pada alasan publik. Pengguna melihat riwayat laporannya sendiri. Penangguhan akun atau organisasi merupakan tindakan tersendiri yang diaudit.

Pembaca publik memerlukan konten terbit, induk yang dapat diakses dan tidak adanya blokir pada tingkat relevan. Media diperiksa kembali pada setiap permintaan turunan. Publikasi revisi dan pemulihan organisasi tetap menghormati pembatasan individual. Admin dapat meninjau turunan media siap melalui sesi privat. Draf, berkas asli dan pengaduan tidak masuk katalog publik.

## Pengaduan dan notifikasi

Pengaduan dimulai pada open. Admin dapat memindahkan ke in_progress, meminta informasi melalui awaiting_user, lalu menandai resolved. Pengguna dapat membalas permintaan informasi, menutup hasil yang diterima atau membuka ulang hasil yang perlu diperiksa. Closed adalah status akhir. Catatan internal mempertahankan status dan hanya terlihat oleh admin.

| Peristiwa | Penerima |
|---|---|
| Pengaduan atau laporan baru | Super Admin dengan hak yang sesuai |
| Tanggapan pengaduan | Pemilik pengaduan atau Super Admin sesuai pelaku |
| Penyelesaian laporan | Masing-masing pelapor |
| Moderasi ulasan atau akun | Pemilik |
| Perubahan publikasi, pemrosesan media atau moderasi organisasi | Penerima yang ditetapkan fondasi mitra |

Notifikasi dalam aplikasi memiliki jumlah belum dibaca, waktu, halaman dan tindakan baca. Tautan ke tiket serta kasus tetap memeriksa sesi dan kepemilikan pada tujuan.

## Editorial dan analitik

Acara, berita, budaya dan FAQ memakai draf privat serta salinan terbit yang diberi nomor versi. Penyuntingan versi usang ditolak. Admin menyimpan draf, memeriksa pratinjau dan menerbitkannya. Pengarsipan mengakhiri akses publik. Acara mencatat jadwal WIB, lokasi dan penyelenggara. Status scheduled, postponed, cancelled dan completed dimasukkan oleh editor. Filter mendatang mengambil acara scheduled dengan akhir yang belum lewat. Berita dan budaya memerlukan penulis, sumber dan ringkasan pada saat terbit. Galeri memakai proses Fase 4.

Tayangan adalah jumlah permintaan detail. Klik kontak menghitung tindakan membuka kontak eksternal. Tren harian dan peringkat memakai jumlah interaksi pada periode terpilih menurut Asia/Jakarta. Favorit, produk, destinasi, ulasan dan perjalanan merupakan hitungan keadaan saat ini. Periode hari ini, 7 dan 30 hari memengaruhi aktivitas. Region membatasi objek dengan wilayah seperti destinasi dan organisasi. Akun, pengaduan dan perjalanan privat tetap dilaporkan sebagai total platform. Dashboard mitra membatasi setiap kueri ke organisasi dan tidak mengembalikan isi itinerary ataupun identitas pengunjung. Angka nol dan rata-rata kosong dapat diperiksa pada organisasi baru.

## Audit dan pemulihan

Admin dapat menelusuri tindakan keamanan dan operasional berdasarkan pelaku, tindakan, objek, hasil dan waktu. ID korelasi menghubungkan peristiwa dalam satu permintaan. Peristiwa historis dapat memiliki metadata kosong. Perlindungan audit bersifat baca-saja pada antarmuka aplikasi. Cadangan dan pemulihan PostgreSQL serta penyimpanan media tetap mengikuti prosedur operasional Fase 4.

Lihat [kamus data dan ERD](../03_DATABASE.md), [referensi API](../04_API.md) dan [hasil pengujian serta matriks modul](../test-reports/PHASE_05.md).
