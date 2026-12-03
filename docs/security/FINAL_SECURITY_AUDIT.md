# Audit keamanan aplikasi

Lingkup audit mencakup kode Laravel, kontrak API, Flutter, situs, worker media, konfigurasi build, migration, dependensi terkunci dan perubahan Git. Bukti utama adalah pembacaan kontrol, pengujian otomatis pada basis data terisolasi dan pemeriksaan konfigurasi. Sertifikasi eksternal serta konfigurasi produksi memerlukan pemeriksaan tersendiri.

| Area | Kontrol dan hasil |
|---|---|
| Akun dan sesi | Regresi registrasi, validasi, reset sekali pakai, rotasi, pencabutan, rate limit, akun ditangguhkan dan MFA Super Admin lulus. Situs memakai sesi server serta CSRF. Flutter memakai secure storage dan menuntut HTTPS pada mode rilis. |
| Otorisasi dan privasi | Tes kepemilikan favorit, perjalanan, laporan, tiket, organisasi dan statistik memeriksa permintaan melalui backend. Catatan internal hanya untuk admin. Pemilik/anggota tetap dilarang mengulas destinasi sendiri setelah beralih peran. |
| Publikasi dan media | Regresi membuktikan draf tetap privat, pembatasan bertahan setelah perubahan, tipe/ukuran/durasi divalidasi dan alur FFmpeg menghasilkan turunan. Media diarsipkan kehilangan akses melalui URL publik. |
| Teks dan lokasi | Tampilan memakai teks DOM untuk konten pengguna. Validasi host/scheme tautan dan koordinat diuji. Kunci Google Maps produksi memerlukan pembatasan aplikasi/referrer dan pengujian dengan pemilik. |
| Observabilitas | Respons menyertakan X-Request-ID buatan server. Pelaporan galat API menyimpan tipe pengecualian serta pola rute. Konten formulir, token dan nilai kueri tidak dimasukkan oleh pelapor tersebut. Audit aplikasi bersifat baca-saja pada antarmuka. |
| Dependensi | Metadata p2 Packagist dicocokkan dengan Composer Semver untuk 120 paket termasuk dev. Dua kecocokan awal pada Laravel; nol setelah pembaruan ke 12.75.0. Sebanyak 95 paket Pub hosted diperiksa terhadap advisori pub.dev; nol kecocokan. Flutter SDK diaudit sebagai toolchain terpisah. |
| Batas layanan audit | Perintah composer audit --locked langsung menemui penolakan proxy pada packagist.org/api/security-advisories. Hasil di atas memakai metadata individual repo.packagist.org melalui TLS, bukan hasil exit 0 dari perintah tersebut. |
| Rahasia di Git | Gitleaks 8.24.3 memindai tujuh commit lokal dan seluruh isi indeks yang disiapkan untuk commit Fase 6. Kedua pemeriksaan menghasilkan nol temuan. |
| Signing | Keystore lokal, sandi, key.properties dan artefak distribusi dikecualikan dari Git. Kunci produksi belum disediakan. |

Sebelum distribusi, ulangi audit pada lockfile yang akan dirilis dan pada citra aktual, periksa aturan bucket, TLS, pengelola rahasia, email dan izin operator di staging. Pemindaian pola rahasia memiliki batas dan tidak membuktikan seluruh riwayat bebas rahasia.
