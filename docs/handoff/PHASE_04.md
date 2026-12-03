# Fase 4 · Media dan katalog UMKM

## Menjalankan lingkungan pengembangan

Dari akar repositori, siapkan PostgreSQL dan file lingkungan seperti pada README. Gunakan disk lokal privat untuk pengembangan. API dan pekerja harus melihat volume yang sama. Jalankan pada basis data pengembangan yang sudah dicadangkan.

```sh
docker compose --env-file services/api/.env build api
docker compose --env-file services/api/.env up -d db api media-worker
docker compose --env-file services/api/.env exec api composer install
docker compose --env-file services/api/.env exec api php artisan migrate
docker compose --env-file services/api/.env exec api php artisan schedule:work
```

Jalankan penjadwal sekali per lingkungan. Pekerja antrean akun dari Fase 2 tetap diperlukan untuk verifikasi email. Situs tersedia pada `/wisata`. Untuk Flutter, jalankan `flutter pub get` lalu `flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1` dari `apps/mobile` untuk emulator Android. Sesuaikan host untuk iOS Simulator dan gunakan HTTPS pada perangkat rilis.

## Dari berkas ke galeri

1. Pengelola aktif memilih destinasi, profil, atau produk milik organisasinya. Server memverifikasi keanggotaan, peran, induk, ukuran dan kuota di dalam transaksi. Satu UUID permintaan per pilihan berkas membuat pengulangan unggah idempoten.
2. Sesi unggah berlaku 30 menit. Server membentuk kunci dari UUID aset. Nama berkas dari perangkat hanya dipakai untuk memeriksa ekstensi. Staging menyimpan berkas asli secara privat. Transaksi PostgreSQL menyimpan status pemrosesan dan pekerjaan pada antrean `media`.
3. Pekerja memeriksa panjang, MIME dari byte, jenis aliran, dimensi dan durasi dengan Fileinfo dan ffprobe. FFmpeg memakai daftar argumen, protokol file, demuxer terbatas, dan batas memori, CPU, ukuran keluaran serta waktu proses. JPEG, PNG dan WebP menjadi JPEG baru. MP4 menjadi H.264 dengan AAC jika ada audio. Seluruh format menghasilkan thumbnail JPEG. Metadata sumber dibuang. Video diputar atas tindakan pengguna.
4. Aset siap dapat dipratinjau pengelola. Posisi array, teks alternatif, keterangan dan penanda sampul merupakan bagian draf. Publikasi memverifikasi ulang aset siap, organisasi, induk dan pembatasan. Galeri destinasi lama tetap dapat dibaca sampai revisi berikutnya diterbitkan. ID destinasi dan status operasional terpisah dari revisi galeri.
5. Pembaca hanya menerima URL turunan dari API. Setiap permintaan memeriksa kembali versi terbit, organisasi dan moderasi. Pembatasan berlaku juga pada URL langsung. Cache respons berkas memakai `no-store`. Salinan yang sebelumnya disimpan pengguna berada di luar kendali server.

## Penyimpanan, batas dan pemulihan

`MEDIA_DISK=local` menggunakan `storage/app/private`. Untuk adapter S3 yang ada dalam arsitektur, gunakan `MEDIA_DISK=s3` dan konfigurasi `AWS_BUCKET`, `AWS_DEFAULT_REGION`, `AWS_ENDPOINT` serta `AWS_USE_PATH_STYLE_ENDPOINT` sesuai penyedia. Konfigurasikan identitas layanan di lingkungan eksekusi dan blokir seluruh akses publik/listing anonim pada bucket. Batasi izin ke objek/prefix yang diperlukan. API dan pekerja memerlukan akses penyimpanan yang sama. FFmpeg selalu bekerja pada salinan sementara lokal. Untuk adapter jarak jauh, API menyiapkan salinan turunan privat per permintaan agar permintaan HTTP Range dapat dilayani. Sediakan ruang disk dan ukur beban jaringan untuk volume produksi.

| Pengaturan | Nilai awal |
|---|---|
| MEDIA_IMAGE_BYTES | 10485760 |
| MEDIA_VIDEO_BYTES | 104857600 |
| MEDIA_VIDEO_SECONDS | 60 |
| MEDIA_MAX_ASSETS | 100 per organisasi |
| MEDIA_QUOTA_BYTES | 1073741824 byte sumber per organisasi |
| DB_QUEUE_RETRY_AFTER | 200 detik, lebih lama dari timeout pekerja 160 detik |

Selaraskan batas reverse proxy dan PHP apabila ukuran diubah. Kuota menghitung ukuran sumber yang dipesan. Kapasitas untuk turunan, ruang kerja dan cadangan perlu diperhitungkan terpisah. Kegagalan validasi menghasilkan status gagal dan notifikasi. Pengelola dapat meminta proses ulang hingga tiga pengajuan. Pekerjaan infrastruktur yang gagal sementara dapat diambil kembali oleh pekerja database. `php artisan media:expire` membersihkan sesi staging kedaluwarsa dan direktori kerja lokal berusia lebih dari satu hari. Penghapusan logis menjaga histori katalog. Penghapusan permanen arsip membutuhkan kebijakan retensi yang disetujui.

## UMKM dan visibilitas

Wisatawan dengan email terverifikasi mendaftar melalui Profil. Satu transaksi membuat organisasi UMKM aktif, keanggotaan pemilik, peran dan draf profil. Pengguna dapat berpindah antara Wisatawan, Pokdarwis dan UMKM sesuai hak masing-masing. Publikasi normal dilakukan pengelola sendiri. Konflik versi dilaporkan dengan HTTP 409. Daftar publik dan detail memerlukan organisasi aktif, profil terbit, objek terbit dan pembatasan individual kosong. Produk juga mengikuti status profil induk. Pemulihan organisasi tidak menghapus pembatasan individual.

Harga adalah informasi opsional dalam rupiah. Nilai kosong ditampilkan sebagai harga belum diketahui. Direktori mendukung pencarian, wilayah, kategori, rentang harga dan paginasi. Dari destinasi, tautan menampilkan usaha di wilayah yang sama. Tindakan kontak membuka telepon atau WhatsApp. Tayangan menghitung pembacaan detail, klik kontak menghitung permintaan tautan yang valid. Keduanya merupakan jumlah aktivitas, bukan jumlah orang unik atau penjualan. Statistik tersedia per organisasi. Pemberitahuan menggunakan fondasi kegiatan mitra Fase 3 dan mencatat pemrosesan, publikasi serta moderasi.

## Pemeriksaan pemilik produk

Coba alur Pokdarwis dengan foto dan video pada destinasi terbit. Simpan ulang urutan di draf, buka sebagai tamu, lalu terbitkan. Coba alur UMKM dengan produk tanpa harga, tambahkan harga dalam revisi baru, lalu periksa tampilan publik sebelum dan sesudah terbit. Gunakan dua organisasi dan Super Admin dengan MFA untuk memeriksa ruang lingkup serta pencabutan URL. Validasi pemilih berkas, pemutar video dan pembukaan telepon/WhatsApp pada perangkat Android dan iOS yang digunakan untuk rilis.

## Ketergantungan berikutnya

Fase 5 dapat menggunakan ID stabil destinasi, organisasi, entri, aset, peristiwa audit dan notifikasi untuk pelaporan konten, ulasan, pengaduan dan moderasi kasus. Dashboard lintas organisasi, pengelolaan pengguna, berita, acara wisata serta artikel budaya masih terjadwal pada fase berikutnya. Aktivitas mitra normal tetap memakai publikasi mandiri. Lihat laporan pengujian dan kontrak untuk batas bukti saat ini.
