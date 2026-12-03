# Keputusan produk dan arsitektur

Pada 2 Desember 2026 pengguna menetapkan publikasi mandiri dan moderasi setelah terbit. Akun aktif dengan email terverifikasi memperoleh peran Pokdarwis melalui transaksi pendaftaran organisasi. Aktivasi ini memberi hak kelola pada organisasi tersebut. Status ini tidak menyatakan adanya sertifikasi resmi. Persyaratan dokumen administratif belum ditetapkan.

Role yang didukung adalah Wisatawan, Pokdarwis, UMKM dan Super Admin. Tamu dapat membaca katalog. Super Admin memakai MFA. Hak UMKM mandiri direncanakan pada Fase 4. Data dan kode role historis tetap tersimpan untuk kompatibilitas.

ID destinasi dan referensi favorit serta itinerary tetap stabil. Data publik adalah proyeksi revisi yang diterbitkan, sedangkan draf disimpan terpisah. Pemilik dapat mengarsipkan destinasi. Super Admin dapat menerapkan pembatasan dengan alasan. Penangguhan organisasi menyembunyikan seluruh destinasinya. Pemulihan organisasi mempertahankan pembatasan konten individual. Waktu wisata lokal mengikuti Asia/Jakarta.

Google Maps tetap menjadi penyedia lokasi. Lingkungan tanpa kunci menggunakan koordinat dan petunjuk arah eksternal. Pengaktifan layanan berbayar memerlukan keputusan terpisah.

Lihat [serah terima Fase 3](docs/handoff/PHASE_03.md).

## Fase 4 · Katalog dan media

- Pustaka aset berada dalam cakupan organisasi dan satu induk. Posisi, teks alternatif dan sampul disimpan per revisi agar perubahan draf tidak memengaruhi galeri publik.
- Gunakan Laravel Filesystem dengan disk lokal privat pada pengembangan dan adapter S3 untuk storage kompatibel. Antrean PostgreSQL dan FFmpeg memproses turunan. Berkas sumber selalu privat.
- Profil dan produk memakai satu model entri berversi dengan jenis eksplisit dan pemeriksaan visibilitas induk. Kontak eksternal dan harga bersifat informatif. Onboarding serta publikasi UMKM dilakukan mandiri. Moderasi pascapublikasi memerlukan MFA, alasan dan audit.

## Keputusan Fase 5

- Pemilik dan anggota aktif Pokdarwis dilarang mengulas destinasi organisasi sendiri. Pemeriksaan memakai afiliasi pada server meskipun peran aktif adalah Wisatawan.
- Ulasan diterbitkan langsung dan kunjungan tidak diberi label terverifikasi. Pengaduan bersifat privat. Laporan memicu pemeriksaan pascapublikasi. Visibilitas berubah melalui tindakan yang berwenang.
- Super Admin harus memakai MFA aktif. Dasbor mendukung penangguhan dan pemulihan grant yang sebelumnya aktif. Akun sendiri dan akun dengan grant Super Admin dilindungi dari perubahan melalui panel tersebut.
- Acara, berita, budaya dan FAQ berbagi penyimpanan revisi. Tampilan dan validasi dibedakan menurut jenis. Jadwal lokal menggunakan Asia/Jakarta.
- Analitik menghitung kejadian aktual. Nilai tayangan dapat menghitung kunjungan berulang. Harga dan klik kontak bersifat informatif.

## Verifikasi rilis Fase 6

Build release Android membaca signing distribusi hanya dari konfigurasi privat lokal. Tanpa konfigurasi tersebut, kompilasi menghasilkan artefak unsigned untuk memeriksa toolchain. Endpoint distribusi dan kredensial harus diberikan oleh operator sebelum membangun kandidat yang akan dipasang. Workflow QA manual menghindari pemicu deployment atau biaya runner otomatis. Tidak ada perubahan model peran, persetujuan mitra, kebijakan publikasi maupun retensi data.
