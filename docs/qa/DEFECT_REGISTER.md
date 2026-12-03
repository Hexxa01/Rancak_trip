# Daftar temuan Fase 6

| ID | Tingkat | Bukti awal dan dampak | Perbaikan dan verifikasi | Status |
|---|---|---|---|---|
| QA-01 | Tinggi | Versi terkunci Laravel 12.72.0 cocok dengan PKSA-nbbk-znnv-3y2b dan PKSA-273f-gxck-7gpy. | Pembaruan terbatas ke 12.75.0. Pencocokan ulang advisori Packagist dan seluruh regresi backend lulus. | Diperbaiki |
| QA-02 | Tinggi | Gradle menetapkan signing debug secara eksplisit untuk release. Artefak distribusi dapat salah dianggap bertanda tangan resmi. | Konfigurasi distribusi mengambil key.properties privat bila tersedia. Tanpa berkas tersebut, release APK dan AAB benar-benar dibangun tanpa tanda tangan. | Diperbaiki |
| QA-03 | Sedang | Seed instalasi baru menyisipkan empat peran historis di luar peran aktif produk. Guard menolak aktivasinya. | Seed hanya membuat empat kode akun aktif. Tes membandingkan daftar tepat peran alih-alih jumlah delapan baris. Database yang sudah ada tetap dipertahankan. | Diperbaiki |
| QA-04 | Rendah | Dua puluh galeri kosong memicu dua puluh kueri media PostgreSQL. | Pengembalian awal tanpa kueri. Jumlah kueri terukur turun menjadi nol dan dikunci oleh tes. | Diperbaiki |
| QA-05 | Sedang | Penggantian konten situs membuat fokus papan ketik kehilangan konteks. Garis fokus emas pada latar terang sulit dibedakan. | Setelah navigasi sukses fokus berpindah ke judul. Indikator fokus memiliki batas gelap dan halo terang. Tes empat lebar layar dan pemulihan jaringan lulus. | Diperbaiki |

Lima temuan implementasi, terdiri dari nol kritis, dua tinggi, dua sedang dan satu rendah. Kelimanya diperbaiki. Persyaratan tanda tangan resmi, perangkat, UAT dan infrastruktur dicatat terpisah dalam [daftar kendala rilis](../release/KNOWN_ISSUES.md).
