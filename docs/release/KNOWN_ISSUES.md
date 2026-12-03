# Kendala dan risiko tersisa

| Prioritas rilis | Dampak | Penanggung jawab dan bukti untuk menutup |
|---|---|---|
| Tinggi | Belum ada staging/uji integrasi layanan publik aktual | Operator menyediakan domain HTTPS, email, bucket privat, backup terenkripsi, layanan peta berkunci dan monitoring; verifikasi dari klien |
| Tinggi | Distribusi Android tertahan. Release APK dan AAB diuji tanpa tanda tangan, endpoint kompilasi release adalah placeholder | Pemilik aplikasi memasok identitas signing melalui penyimpanan aman, menetapkan endpoint, membangun ulang dan menguji instalasi |
| Tinggi | Pengujian iOS belum dapat dijalankan pada Linux | Tim iOS memverifikasi Mac, Xcode, provisioning, Keychain, target perangkat, build dan pengujian |
| Tinggi | Penerimaan pengguna dan persetujuan produksi belum tersedia | Pelaksana UAT menjalankan skenario dan pemilik menandatangani keputusan per platform |
| Sedang | Android device testing, pembaca layar native dan perilaku aplikasi eksternal belum terukur | Jalankan pada emulator/perangkat dan catat versi OS serta hasil |
| Sedang | Layanan audit Composer terpusat dibatasi jaringan; pemindaian menggunakan metadata per paket | Jalankan composer audit --locked pada runner dengan akses endpoint resmi |
| Sedang | Pengukuran HTTP memakai data kecil dan host bersama; waktu katalog bervariasi | Benchmark ulang p50/p95 dan kueri dengan volume staging representatif |
| Sedang | CI remote dan required checks belum diverifikasi | Jalankan workflow manual dengan runner/kuota disetujui; periksa aturan cabang |
| Rendah | Uji browser panjang dapat menyentuh batas 429 lingkungan bersama atau jendela pemilih koordinat sudah menutup ketika penggerak browser menyelesaikan klik | Jadwalkan suite E2E tersendiri dan laporkan setiap pengulangan; pembatasan server tetap aktif |

Status ini terpisah dari daftar defect implementasi. Sebagian nama peran lama masih terdapat pada pratinjau debug dan histori. Peran aktif server tetap mengikuti blueprint saat ini.
