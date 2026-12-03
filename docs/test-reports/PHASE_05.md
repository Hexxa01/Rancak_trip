# Laporan pengujian dan matriks modul Fase 5

Pengujian pada 3 Desember 2026 WIB menggunakan Laravel, PostgreSQL, Chromium, FFmpeg, Flutter 3.44 dan Android SDK. Dasar Fase 4 adalah `1b5145c9bb2090b2acfc9b731d5c5f2bfb193360` pada cabang work. Sebelum implementasi, 51 pengujian backend dengan 635 asersi, 33 pengujian unit/widget dan dua pengujian Flutter melalui HTTP lulus. PHPUnit menggunakan basis data khusus pengujian. Pengujian browser memakai basis data E2E terpisah serta akun DEMO sementara.

## Hasil akhir

| Perintah aktual | Kode keluar | Lulus | Gagal | Dilewati | Terblokir |
|---|---:|---:|---:|---:|---:|
| `php artisan test` | 0 | 59 tes, 845 asersi | 0 | 0 | 0 |
| `vendor/bin/pint --test` pada berkas PHP yang berubah | 0 | 32 berkas | 0 | 0 | 0 |
| `composer validate --strict` | 0 | 1 pemeriksaan | 0 | 0 | 0 |
| `node --input-type=module --check <services/api/public/wisata-assets/app.js` dan `php artisan view:cache` | 0 | 2 pemeriksaan | 0 | 0 | 0 |
| `python scripts/test-wisata-web.py` | 0 | 1 perjalanan Chromium Fase 1–4 | 0 | 0 | 0 |
| `python scripts/test-ekosistem-web.py` | 0 | 1 perjalanan Chromium lintas akun | 0 | 0 | 0 |
| `RANCAK_COMPOSE=/workspace/.rancak-cloud/compose sh scripts/test-migrasi-pokdarwis.sh` | 0 | 1 migrasi menyeluruh dan rekonsiliasi data lama | 0 | 0 | 0 |
| `dart format --output=none --set-exit-if-changed lib test test_live` | 0 | 29 berkas | 0 | 0 | 0 |
| `flutter analyze --no-pub` | 0 | 1 analisis, 0 temuan | 0 | 0 | 0 |
| `flutter test --no-pub --reporter expanded` | 0 | 36 tes unit/widget | 0 | 0 | 0 |
| `flutter test --no-pub test_live/catalog_api_smoke_test.dart` | 0 | 1 integrasi HTTP katalog | 0 | 0 | 0 |
| `flutter test --no-pub test_live/traveler_api_smoke_test.dart` | 0 | 1 integrasi HTTP wisatawan | 0 | 0 | 0 |
| `flutter build apk --debug --no-pub` | 0 | 1 APK debug | 0 | 0 | 0 |
| `docker build --secret id=cloud_ca,src=/etc/ssl/certs/ca-certificates.crt -t rancak-api:phase5 services/api` | 0 | 1 citra | 0 | 0 | 0 |
| Pemeriksaan kontrak JSON terhadap `php artisan route:list --path=api/v1 --json` dan resolusi referensi lokal | 0 | 134 operasi | 0 | 0 | 0 |

Perintah PHP dijalankan dalam kontainer API. Dua pengujian Flutter langsung menggunakan `--dart-define=API_BASE_URL=http://api:8000/api/v1` dan `http://rancak-fase2-web:8000/api/v1` sesuai tujuan. Build debug memakai alamat emulator `http://10.0.2.2:3000/api/v1`. Pada mesin lain sesuaikan host. Situs menggunakan Blade dan JavaScript tanpa tahap bundling terpisah.

## Cakupan bukti

| Area | Bukti |
|---|---|
| Autentikasi, akun dan organisasi | Regresi sesi dan rotasi, MFA, pemulihan, isolasi kepemilikan dan publikasi. Skenario administrasi menguji pencabutan sesi, penolakan perubahan akun khusus, lingkup grant dan audit tindakan. |
| Ulasan dan rating | Konflik kepentingan pemilik serta anggota lintas peran, batas rating, kepemilikan, edit, larangan mengubah ulasan termoderasi, penghapusan, nilai kosong dan hitungan setelah hide/restore. |
| Laporan dan moderasi | Dua pelapor, deteksi duplikasi, satu kasus aktif, riwayat sendiri, penolakan akses admin, alasan keputusan, perubahan agregat dan notifikasi. Chromium menulis ulasan dan memproses kasus melalui formulir. Permintaan HTTP dari sesi browser memverifikasi dampak langsung pada API, identitas dan akses lintas akun. |
| Pengaduan | Pengaduan pribadi, akses silang 404, catatan internal, transisi ilegal, tanggapan dan pembukaan ulang. Browser membuat pengaduan dan menangani status dengan MFA. |
| Acara, berita, budaya, FAQ | Pemisahan draf dan publik, jenis, metadata, versi usang, tanggal terbalik, pembatalan, penundaan, publikasi/arsip, filter, penanganan teks dan kategori. Alur FAQ melalui formulir dan pembacaan tamu pada lebar 360 piksel. Tiga jenis editorial lain juga diuji melalui HTTP dari browser. |
| Media | PNG sintetis diproses melalui pekerja FFmpeg, diperiksa sebagai turunan privat, diterbitkan, lalu pengarsipan artikel menutup URL publik. Regresi media Fase 4 tetap lulus. |
| Notifikasi dan audit | Pembatasan penerima dan peran aktif, jumlah belum dibaca, pembacaan massal, penolakan audit untuk peran biasa dan filter audit admin. |
| Analitik lintas organisasi dan wilayah | Uji mengambil data detail dan klik aktual, membuat favorit serta itinerary, membuka profil dan produk, kemudian mencocokkan agregat, peringkat produk dan data berdasarkan wilayah. Pengelola organisasi kedua ditolak. Itinerary privat tidak muncul pada respons statistik. |
| Flutter | Widget menguji navigasi berita tamu, detail tiket serta kasus admin. Dua tes HTTP nyata mencakup katalog, pemulihan sesi, ulasan, pengaduan, laporan, favorit serta itinerary. |

Dua regresi awal menempatkan informasi DEMO dan tombol coba ulang di luar area interaksi. Tautan bantuan dan filter rating dipindahkan ke bilah aplikasi. Kedua pengujian asli dijalankan kembali tanpa mengurangi asersi. Pengujian UI Chromium juga diperbaiki agar pemilih tombol ulasan dapat membaca label dengan rating maupun tanpa rating.

## Matriks modul aktif

Lulus pada tabel mencakup pemeriksaan Fase 5 yang relevan bagi modul. Cakupan pengujian perangkat fisik dan produksi dibahas di bawah.

| Modul | Backend | Situs | Flutter | Pembuktian dan batas |
|---|---|---|---|---|
| M01 Akun | Aktif | Aktif | Aktif | Lulus regresi autentikasi, sesi dan peran |
| M02 Eksplorasi | Aktif | Aktif | Aktif | Lulus filter, rekomendasi dan katalog HTTP |
| M03 Detail destinasi | Aktif | Aktif | Aktif | Lulus pengujian detail dan ringkasan rating |
| M04 Peta | Aktif | Aktif | Aktif | Lulus regresi koordinat dan URL. Peta eksternal dengan kunci produksi belum diuji |
| M05 Trip Planner | Aktif | Aktif | Aktif | Lulus regresi itinerary privat dan penyimpanan |
| M06 Favorit | Aktif | Aktif | Aktif | Lulus regresi favorit dan hitungan analitik |
| M07 Onboarding mitra | Aktif | Aktif | Aktif | Lulus alur mandiri dua jenis organisasi |
| M08 Pokdarwis | Aktif | Aktif | Aktif | Lulus kepemilikan, revisi dan publikasi |
| M09 UMKM | Aktif | Aktif | Aktif | Lulus katalog, profil, kontak dan moderasi |
| M11 Media | Aktif | Aktif | Aktif | Lulus pemrosesan, turunan dan visibilitas |
| M12 Status operasional | Aktif | Aktif | Aktif | Lulus regresi status manual |
| M13 Ulasan | Aktif | Aktif | Aktif | Lulus konflik kepentingan, kepemilikan, moderasi dan agregasi |
| M14 Event | Aktif | Kelola/baca | Baca | Lulus draf, publikasi, jadwal, perubahan status dan arsip |
| M15 Berita dan budaya | Aktif | Kelola/baca | Baca | Lulus versi terbit, media dan detail berita Flutter |
| M16 Kontak eksternal | Aktif | Aktif | Aktif | Lulus validasi tautan dan hitungan klik. Panggilan operator tidak diuji |
| M17 Notifikasi dan bantuan | Aktif | Aktif | Aktif | Lulus kepemilikan, notifikasi, FAQ serta pengaduan |
| M18 Administrasi | Aktif | Dasbor lengkap | Pemeriksaan dan ringkasan | Lulus MFA, penanganan kasus, pembatasan dan pengaduan |
| M19 Analitik | Aktif | Aktif | Aktif | Lulus agregasi sumber nyata, periode dan isolasi |
| M20 Keamanan dan audit | Aktif | Baca untuk admin | Baca untuk admin | Lulus pemeriksaan otorisasi dan audit. Audit keamanan eksternal belum dilakukan |

M10 merupakan referensi historis. Akses rilis aktif mengikuti peran produk. Beberapa nama peran lama tetap ada pada pratinjau debug Fase 1 dan pengujian regresinya.

## Batas verifikasi dan kesiapan fase berikutnya

Gerbang implementasi Fase 5 lulus pada lingkungan pengembangan. Uji widget, HTTP dan APK debug tidak menguji distribusi melalui toko aplikasi. Uji perangkat Android/iOS fisik, build iOS pada Mac, penandatanganan rilis, uji beban, aksesibilitas menyeluruh, pemulihan cadangan, UAT, penanganan jaringan putus dan pemeriksaan keamanan penuh dijadwalkan untuk Fase 6. Penilaian kelayakan produksi belum dilakukan. Status pengiriman Git dicatat terpisah.
