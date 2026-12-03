# Penyiapan staging

Sediakan host terisolasi, PostgreSQL, storage privat, URL HTTPS, pengiriman email pengujian dan worker akun serta media. Gunakan secrets staging terpisah. Set APP_ENV=staging, APP_DEBUG=false, APP_URL ke URL HTTPS staging dan SESSION_SECURE_COOKIE=true. Atur DB, antrean, MEDIA_DISK, batas unggah dan backend email. Jika Maps digunakan, batasi kunci browser pada domain dan API tujuan. Verifikasi middleware reverse proxy, batas ukuran unggah, hak akses objek dan cookie melalui HTTPS.

Instal dependensi dari composer.lock, jalankan pemeriksaan config, route dan view cache, siapkan cadangan, lalu migrasikan staging dan periksa /api/v1/health. Jalankan scheduler dan worker melalui pengawas proses. Pakai akun UAT terpisah untuk setiap aktor, MFA untuk Super Admin dan data yang mendapat izin. Periksa antrean gagal, korelasi X-Request-ID, penolakan akses dan ketersediaan turunan media sebelum membuka beta. Jangan seed akun produksi untuk keperluan tes.

Compose proyek dipakai untuk pengembangan. Build dan smoke lokal memakai APP_ENV=production serta debug mati pada kontainer terisolasi. Host publik staging, penyimpanan terkelola dan konfigurasi DNS/TLS aktual belum diverifikasi.

Workflow verifikasi GitHub hanya dapat dipicu manual. Job backend menggunakan PostgreSQL dan FFmpeg dalam Compose, audit Composer, tes, cache Blade dan latihan migrasi/pemulihan. Job Flutter menggunakan citra versi terkunci untuk format, analisis dan widget. Build Android dan browser E2E memiliki bukti lokal tersendiri. Jalankan workflow saat kuota/runner disetujui; verifikasi status run dan required checks pada repositori.
