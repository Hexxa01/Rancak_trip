# Pemulihan versi aplikasi

Catat SHA kandidat, versi skema, image, manifes media dan konfigurasi runtime sebelum perubahan. Hentikan promosi jika pemeriksaan sesi, hak akses, publikasi/media atau integritas data gagal. Pertahankan log yang telah disanitasi beserta ID permintaan dan periksa dampak kepada pengguna.

Fase 6 tidak menambah migrasi skema. Uji versi aplikasi yang akan dipulihkan terhadap salinan DB terlebih dahulu. Commit Fase 5 memakai Laravel yang terdampak advisori; persetujuan penanganan risiko diperlukan sebelum mengaktifkan versi tersebut di lingkungan publik. Utamakan build koreksi yang mempertahankan patch keamanan. Jika data perlu dipulihkan, gunakan basis dan direktori baru sesuai laporan pemulihan. Verifikasi akun, grant, draf/terbit, media, antrean dan migrasi sebelum mengalihkan trafik. Rotasi atau pencabutan kredensial hanya melalui operator yang berwenang. Belum ada rollback produksi yang dijalankan.
