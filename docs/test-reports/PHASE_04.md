# Laporan pengujian Fase 4

Pengujian pada 3 Desember 2026 WIB menggunakan Laravel, PHP 8.3, PostgreSQL 17, FFmpeg, Chromium, Flutter 3.44 dan Android SDK. Dasar perubahan adalah commit Fase 3 `61260ea5ec843fb051dd43f70ab37bc3a928382d`. Sebelum perubahan, backend lulus 44 tes dengan 383 asersi. Flutter lulus 31 tes unit/widget dan dua pengujian API langsung. Pengujian PHPUnit memakai database khusus pengujian dan E2E memakai database terpisah. Semua foto dan video uji dibuat secara sintetis.

| Perintah atau pemeriksaan | Kode keluar | Lulus | Gagal | Dilewati | Terblokir |
|---|---:|---:|---:|---:|---:|
| `php artisan test` | 0 | 51 tes, 635 asersi | 0 | 0 | 0 |
| `php artisan test --filter=test_real_image_video` dengan MEDIA_DISK=s3 | 0 | 1 tes, 98 asersi | 0 | 0 | 0 |
| Baca objek asli secara anonim dari emulator S3 lokal | 0 | 1 penolakan HTTP 403 | 0 | 0 | 0 |
| `sh scripts/test-migrasi-pokdarwis.sh` dengan RANCAK_COMPOSE | 0 | 1 rekonsiliasi | 0 | 0 | 0 |
| `python scripts/test-wisata-web.py` | 0 | 1 perjalanan Chromium | 0 | 0 | 0 |
| Hentikan pekerja media E2E, unggah, periksa tabel jobs, hidupkan pekerja dan lanjutkan Chromium | 0 | 1 pemulihan | 0 | 0 | 0 |
| `dart format --output=none --set-exit-if-changed lib test test_live`, `flutter analyze --no-pub` | 0 | 2 pemeriksaan | 0 | 0 | 0 |
| `flutter test --no-pub --reporter expanded` | 0 | 33 tes | 0 | 0 | 0 |
| `flutter test --no-pub test_live/catalog_api_smoke_test.dart` dengan API_BASE_URL API dev | 0 | 1 tes HTTP | 0 | 0 | 0 |
| `flutter test --no-pub test_live/traveler_api_smoke_test.dart` dengan API_BASE_URL API E2E | 0 | 1 tes HTTP | 0 | 0 | 0 |
| `flutter build apk --debug --no-pub --dart-define=API_BASE_URL=http://10.0.2.2:3000/api/v1` | 0 | 1 APK | 0 | 0 | 0 |
| `docker build --secret id=cloud_ca,src=/etc/ssl/certs/ca-certificates.crt -t rancak-api:phase4 services/api` | 0 | 1 image | 0 | 0 | 0 |
| `vendor/bin/pint --test` pada 21 berkas PHP yang berubah, `composer validate --strict` | 0 | 2 pemeriksaan | 0 | 0 | 0 |
| `php artisan view:cache`, `node --input-type=module --check <services/api/public/wisata-assets/app.js` | 0 | 2 pemeriksaan situs | 0 | 0 | 0 |
| `openapi-spec-validator contracts/openapi.json` | 0 | 1 kontrak | 0 | 0 | 0 |
| Build iOS | — | — | — | — | 1, lingkungan Linux tanpa Xcode |

Opsi integrasi Flutter menggunakan `--dart-define=API_BASE_URL=http://api:8000/api/v1` atau `http://rancak-fase2-web:8000/api/v1` serta kotak email pengujian lokal. Uji storage memakai adapter AWS Flysystem dan emulator S3 Moto terisolasi. Klien Laravel dan pekerja melakukan permintaan HTTP ke layanan tersebut. FFmpeg dan ffprobe benar-benar dijalankan. Pengujian storage mengulang bagian suite API, sehingga angka pada tabel tidak dijumlahkan sebagai tes unik.

## Cakupan bukti

| Bagian | Bukti dan hasil |
|---|---|
| Unggah dan validasi | JPG, PNG, WebP, MP4, MIME deklaratif bertentangan, byte rusak, format terlarang, nama berkas dengan komponen direktori, ukuran, durasi berlebih, sesi kedaluwarsa, kuota dan UUID idempoten. |
| Penyimpanan privat | Endpoint asli ditolak, URL turunan menolak akses sebelum terbit, aset organisasi lain ditolak, akses langsung dicabut setelah moderasi. Respons media privat dan no-store. |
| Pemrosesan | Thumbnail JPEG dan dimensi diperiksa. MP4 diproses dan disajikan sebagai video. Timeout probe dipicu dengan batas pengujian yang sangat singkat. Percobaan ulang atas ID yang sama berhasil. Direktori kerja dibersihkan. |
| Galeri Pokdarwis | Unggah foto dan video, atur sampul, simpan draf, periksa galeri lama, terbitkan, ubah urutan dan terbitkan kembali. Penutupan sementara destinasi tetap berlaku. Super Admin dengan MFA menyembunyikan aset dan publikasi ulang ditolak. |
| Onboarding dan multi-peran | Dua organisasi independen, satu akun dengan Wisatawan, Pokdarwis dan UMKM, aktivasi berulang idempoten. Kegagalan transaksi yang disimulasikan tidak meninggalkan profil atau grant aktif. |
| Katalog dan visibilitas | Produk di bawah profil draf/arsip tersembunyi. Draf harga tidak mengubah harga publik. Konflik versi, harga negatif, arsip, terbit ulang, histori dan hapus logis diuji. |
| Isolasi dan moderasi | Periksa detail privat, penghapusan produk atau media organisasi lain, statistik dan peran. Pembatasan profil, produk, media dan organisasi diperiksa pada pembacaan publik dan penerbitan ulang. |
| Kontak dan statistik | Validasi nomor, tautan tel dan wa.me, hitungan aksi kontak, cakupan per organisasi serta akses Super Admin dengan MFA. |
| Situs | Registrasi hingga publikasi produk dan pengambilan thumbnail nyata oleh tamu pada viewport 360 × 800. Pemeriksaan overflow, harga tidak diketahui, alur akun, Pokdarwis, lokasi, favorit dan itinerary ikut dijalankan. |
| Flutter | Widget katalog tamu dan dasbor pemilik. Integrasi Dio dengan API nyata mengaktifkan akun multi-peran, mengunggah PNG, menunggu antrean, menerbitkan produk dan membaca galeri sebagai tamu. |
| Regresi | Seluruh suite Fase 1–3 dijalankan kembali, termasuk akses terlarang, MFA, revisi destinasi, favorit, itinerary dan pemulihan sesi. Rekonsiliasi migrasi mempertahankan referensi lama. |

## Batas verifikasi dan percobaan sebelumnya

- Pada pengembangan, satu pengujian MIME awal mengirim MIME bawaan dari fixture Laravel. Fixture kemudian menggunakan UploadedFile dengan deklarasi MIME eksplisit. Satu pengulangan Chromium sempat melewati batas tunggu saat berpindah peran. Eksekusi lengkap terakhir lulus. Timeout jaringan buatan pada setiap perangkat belum diuji.
- Native file picker, pemutaran melalui codec perangkat, dan perpindahan ke aplikasi telepon/WhatsApp belum diuji pada perangkat fisik. APK debug dibangun. Xcode dan perangkat iOS tidak tersedia.
- Kebijakan bucket, akses IAM, performa CDN, kapasitas produksi dan Google Maps dengan kunci produksi belum divalidasi. Gunakan pemeriksaan lingkungan target sebelum rilis. Pengujian lokal tidak menghubungi penyimpanan berbayar atau membuka pesan WhatsApp pengguna.
