# Serah terima Fase 2

## Cakupan

- API Laravel dengan Sanctum untuk Flutter, sesi Laravel dan CSRF untuk web. Situs Wisatawan berada di `/wisata`, dan URL layanan Fase 1 tetap tersedia.
- Registrasi memberi peran Wisatawan. Email terverifikasi diperlukan sebelum mengaktifkan peran. Peran Pokdarwis dan UMKM juga memerlukan grant disetujui, organisasi terverifikasi, dan keanggotaan yang cocok. Grant bawaan migration berstatus `PENDING` sehingga grant lama memerlukan peninjauan operator.
- Favorit privat pada akun. Itinerary privat multi-hari, dapat diedit dan disalin sebagai teks. Rekomendasi menyaring destinasi terbit berdasarkan wilayah, kategori, fasilitas, harga dan status.
- Flutter memakai Dio, Riverpod, go_router, tema Material 3 dan penyimpanan aman platform. Situs memakai Laravel Blade, CSS responsif dan JavaScript asli dengan komponen yang memanggil pengendali yang sama. Website melayani pengguna wisatawan, sementara navigasi pengelola tetap berada di Flutter.

## Menjalankan

Ikuti [panduan proyek](../../README_RUN.md) untuk Docker Compose atau PHP lokal.
Jalankan berikut dari lingkungan API, dengan kredensial PostgreSQL **pengembangan**:

```sh
composer install --no-interaction
php artisan migrate --seed
php artisan queue:work --sleep=1 --tries=3
```

Buka `/wisata` pada host API. Flutter memerlukan `flutter pub get --enforce-lockfile`
dan `API_BASE_URL` yang mengarah ke `/api/v1`, mengikuti pengaturan emulator dan
perangkat di panduan proyek. Gunakan HTTPS pada perangkat selain emulator pengembangan
dan pada rilis. Web ditempatkan pada origin yang sama dengan Laravel.

Kode verifikasi dan reset berlaku 30 menit. Jika `RANCAK_ACCOUNT_MAIL=false` di
lingkungan `local` atau `testing`, pekerja antrean menulis surat ke
`services/api/storage/app/private/kotak-akun` dengan visibilitas privat. Salin
kode dari berkas yang ditujukan kepada akun uji. Batasi akses direktori ini ke
operator pengembangan dan bersihkan salinan uji sesuai retensi lokal. Job antrean
terenkripsi. SMTP sungguhan memerlukan konfigurasi mailer yang sesuai,
`RANCAK_ACCOUNT_MAIL=true` dan pekerja antrean. Pengiriman produksi belum diuji.
Gunakan `SESSION_DRIVER=database`, cookie HttpOnly, SameSite=Lax, dan Secure
pada HTTPS untuk web. Simpan `APP_KEY` dan kredensial pada pengelola rahasia.

## Skema dan sesi

Migration `2026_12_02_000001_create_traveler_foundation.php` menambah metadata
sesi dan MFA pada akun, status grant, harga IDR opsional, token Sanctum,
kode verifikasi ter-hash, audit keamanan, favorit unik, itinerary, hari, dan
persinggahan. Tabel reset sandi, sesi, peran, role assignment, dan keanggotaan
organisasi dari Fase 1 digunakan kembali. Migration maju tanpa reset data.

Token mobile berlaku delapan jam. Web memakai ID sesi cookie dan batas absolut
delapan jam. Pembaruan memerlukan sandi dan merotasi sesi atau token. Logout
mencabut sesi aktif. Reset sandi mencabut seluruh sesi. Perubahan status user
melalui model juga mencabut seluruh sesi. Perubahan kebijakan akses harus
menggunakan jalur model/layanan agar pencabutan dan audit berjalan. Middleware
mengecek status akun, versi sesi, waktu habis, peran dan cakupan pada setiap
permintaan relevan, termasuk saat token masih valid secara format.

MFA Super Admin menggunakan TOTP enam angka, periode 30 detik, tanpa pakai ulang.
Operator berwenang dapat menyiapkan autentikator akun dengan grant
`SUPER_ADMIN` yang sudah disetujui lewat `php artisan rancak:mfa-super-admin ID_AKUN`.
Masukkan rahasia Base32 dari autentikator dan kode pembukti lewat masukan
tersembunyi. Perintah mengganti konfigurasi MFA dan mencabut sesi lama.
Aktivasi Super Admin memerlukan verifikasi baru yang berlaku 15 menit dan
merotasi sesi pada elevasi. Registrasi publik hanya dapat memberi Wisatawan.
Kemampuan administrasi yang ada pada fase ini hanya pemeriksaan akses terautentikasi.

## Aturan wisatawan dan kontrak

- Semua query data privat menggunakan ID akun yang diturunkan dari sesi server.
  Itinerary akun lain menghasilkan 404. Entri favorit menggunakan pasangan
  unik akun dan destinasi. Saat destinasi diarsipkan, daftar favorit publik
  menyembunyikannya. Itinerary menyimpan nama dan harga yang diketahui saat
  ditambahkan, menandai persinggahan tidak tersedia dan menyembunyikan ID publik.
- Tanggal dan jam kunjungan diperlakukan sebagai tanggal sipil WIB
  (`Asia/Jakarta`), sementara waktu audit dan metadata memakai waktu server UTC.
  Rentang maksimal 31 hari, 24 persinggahan per hari, waktu `HH:mm` dan durasi
  1–1440 menit tanpa melampaui tengah malam. Jadwal tumpang tindih disimpan
  dengan peringatan. Estimasi menyajikan total harga yang diketahui dan jumlah
  harga yang belum diketahui. Jika semuanya belum diketahui totalnya `null`.
- Hari dihasilkan dari rentang tanggal. Array persinggahan menentukan urutan.
  `PATCH` mengganti agregat secara atomik dan menggunakan `version` untuk
  mendeteksi penulisan bersamaan. Versi basi menghasilkan 409. Penghapusan
  rentang hari dapat menghapus persinggahan di luar rentang baru.
- Rekomendasi memilih destinasi `PUBLISHED`, status bawaan `OPEN`, urutan nama
  lalu ID. Anggaran berarti batas maksimal **per destinasi**. Filter harga
  mengecualikan harga `null`. Rating belum tersedia pada fase ini.
- Referensi pemandu lama masih ada di AGENTS, blueprint, modul 05, definisi role,
  seeder, migration Fase 1 dan pratinjau debug. Data dan migration lama
  dipertahankan. Fase 2 tidak memberikan menu Wisatawan, grant baru,
  atau endpoint pengelolaan pemandu.

Lihat [kontrak OpenAPI](../../contracts/openapi.json) dan [catatan tes](../test-reports/PHASE_02.md).

## Persiapan Fase 3

Fase 3 dapat memakai grant Pokdarwis, validasi keanggotaan organisasi,
pemeriksaan cakupan, dan audit yang sudah tersedia. Onboarding organisasi,
CRUD destinasi, revisi publik/draf, persetujuan Maps, mutasi status dan
antrean persetujuan Admin Wilayah memerlukan rancangan dan pengujian fase
tersendiri. Konfirmasi aturan role dan cakupan Admin Wilayah sebelum
menambahkan endpoint tersebut.
