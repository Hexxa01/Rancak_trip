# Pengukuran performa

Cloud Linux, Laravel, PostgreSQL lokal, data pengembangan. Pengukuran galeri memakai 20 panggilan MediaGallery::publicItems([]) dengan pencatatan kueri aktif dan hrtime. Jalur ini dipakai oleh halaman detail serta editorial.

| Komponen dan metrik | Sebelum | Sesudah |
|---|---:|---:|
| Galeri kosong, jumlah kueri | 20 | 0 |
| Galeri kosong, waktu total satu pengukuran | 26,23 ms | 0,28 ms |

HTTP GET lokal dengan dua klien, satu pemanasan dan 20 pembacaan per rute. Angka dalam ms. Pengujian berbagi host dengan CI lokal dan build. Dataset kecil dan satu rangkaian tidak cukup untuk menetapkan SLO produksi.

| Rute | p50 awal | p95 awal | p50 sesudah | p95 sesudah |
|---|---:|---:|---:|---:|
| health | 31,43 | 39,47 | 44,07 | 48,00 |
| destinations | 55,93 | 59,66 | 87,22 | 157,52 |
| editorial/news | — | — | 54,11 | 58,74 |
| destinations/recommendations | — | — | 71,82 | 88,86 |
| businesses | — | — | 50,96 | 62,66 |

Rangkaian awal terkena pembatasan HTTP 429 setelah dua rute. Tidak ada pengukuran pembanding awal untuk tiga rute terakhir. Waktu HTTP katalog meningkat dalam sampel bersama ini. Penurunan jumlah kueri hanya terukur pada jalur galeri kosong. Untuk kapasitas beta, ukur ulang pada staging dengan volume, konkurensi, distribusi media serta indeks yang menyerupai target.

## Sampel alur per endpoint sesudah pembaruan Laravel

Pengujian berurutan pada basis E2E memakai akun sintetis yang dicabut sesudah pengukuran. Admin mengaktifkan peran dengan TOTP. Semua 63 permintaan terukur berhasil. Persentil 95 menggunakan peringkat terdekat; pada sampel sekecil ini nilainya adalah maksimum. Laju observasi hanya menggambarkan satu klien lokal.

| Alur | Sampel | Rata-rata ms | Median ms | p95 ms | Permintaan/detik |
|---|---:|---:|---:|---:|---:|
| Login | 3 | 315.4 | 324.6 | 344.7 | 3.2 |
| Destinasi | 4 | 34.8 | 35.3 | 36.4 | 28.7 |
| Detail dan rating | 4 | 36.4 | 36.6 | 37.9 | 27.4 |
| Cari | 4 | 39.2 | 35.4 | 54.3 | 25.5 |
| Filter | 4 | 34.9 | 35.8 | 36.7 | 28.7 |
| Peta | 4 | 30.7 | 29.6 | 35.3 | 32.6 |
| Favorit | 4 | 32.7 | 32.7 | 35.1 | 30.6 |
| Itinerary | 4 | 27.1 | 26.8 | 28.6 | 37.0 |
| Rekomendasi | 4 | 31.1 | 30.4 | 34.4 | 32.2 |
| Direktori UMKM | 4 | 24.0 | 23.5 | 26.5 | 41.6 |
| Detail produk | 4 | 26.7 | 26.6 | 28.3 | 37.5 |
| Ulasan | 4 | 25.2 | 25.4 | 26.8 | 39.6 |
| Acara | 4 | 23.0 | 23.4 | 24.5 | 43.4 |
| Berita | 4 | 31.8 | 32.0 | 41.3 | 31.4 |
| Analitik | 4 | 63.2 | 61.1 | 73.5 | 15.8 |
| Daftar akun | 4 | 35.5 | 36.4 | 38.5 | 28.2 |

EXPLAIN ANALYZE agregasi rating pada fixture E2E memakai Index Only Scan melalui destination_visible_reviews; heap fetches 0, waktu eksekusi 0,115 ms dengan 0 baris terlihat. Hasil ini memeriksa rencana akses, bukan biaya pada katalog besar. Pada satu pemuatan beranda Chromium lokal, DOMContentLoaded selesai 103,4 ms dan load 111,3 ms, dengan lima sumber daya berjumlah 170.634 byte transfer. Biaya startup/scroll dan memori Flutter dalam profile mode serta konsumsi worker saat banyak video bersamaan belum terukur pada perangkat atau infrastruktur sasaran.
