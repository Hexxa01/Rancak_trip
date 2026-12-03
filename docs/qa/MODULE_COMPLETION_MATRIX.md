# Matriks verifikasi modul

Seluruh 19 modul aktif memiliki implementasi. Nama kelas berikut merujuk pada pengujian Laravel dalam services/api/tests/Feature; widget Flutter, dua suite HTTP dan perjalanan Chromium melengkapi uji integrasi. Bukti ini berlaku untuk lingkungan QA lokal.

| Modul | Backend | Situs | Flutter | Tes | Status akhir | Bukti dan batas verifikasi |
|---|---|---|---|---|---|---|
| M01 Akun | Sesi dan MFA | authForm | account_screen | TravelerPhaseTest | Implementasi tersedia | TravelerPhaseTest dan browser memeriksa registrasi, verifikasi, sesi, reset, ganti peran, MFA. Pemeriksaan lanjutan — Email pengiriman nyata dan perangkat. |
| M02 Eksplorasi | Katalog publik | catalog | explore_screen | PublicCatalogTest | Implementasi tersedia | PublicCatalogTest, HTTP Flutter, filter wilayah/status serta harga. Pemeriksaan lanjutan — Dataset produksi. |
| M03 Detail destinasi | Detail terbit | destination | detail_screen | PublicCatalogTest | Implementasi tersedia | Detail terbit, rating, status, galeri dan blokir induk. Pemeriksaan lanjutan — Validitas data wisata nyata. |
| M04 Peta | Validasi koordinat | destinationEditor | location_picker | PartnerPublishingTest | Implementasi tersedia | Koordinat dan host Maps divalidasi; pemilih pin dan fallback browser diuji. Pemeriksaan lanjutan — Peta berkunci staging. |
| M05 Trip Planner | Itinerary privat | tripEditor | trips_screen | TravelerPhaseTest | Implementasi tersedia | Itinerary privat, beberapa hari, biaya belum diketahui, konflik jadwal, urutan dan versi. Pemeriksaan lanjutan — UAT perjalanan nyata. |
| M06 Favorit | Favorit per akun | catalog | explore_screen | TravelerPhaseTest | Implementasi tersedia | Kepemilikan, persistensi, tambah/hapus dan dua proses bersamaan. Pemeriksaan lanjutan — Beban puncak. |
| M07 Onboarding | Pendaftaran mitra | organizationForm | partner_screen dan business_screen | PartnerPublishingTest dan BusinessMediaTest | Implementasi tersedia | Pendaftaran mandiri dan aktivasi dua jenis mitra, transaksi dan isolasi. Pemeriksaan lanjutan — UAT organisasi. |
| M08 Pokdarwis | Publikasi destinasi | partnerScreen | partner_screen | PartnerPublishingTest | Implementasi tersedia | PartnerPublishingTest dan Chromium menguji draf, penerbitan dan moderasi. Pemeriksaan lanjutan — UAT pengelola. |
| M09 UMKM | Profil dan produk | businessManager | business_screen | BusinessMediaTest | Implementasi tersedia | BusinessMediaTest serta Chromium memeriksa profil, produk, harga dan kontak. Pemeriksaan lanjutan — Katalog mitra aktual. |
| M11 Media | Turunan dan galeri | mediaEditor | gallery | BusinessMediaTest | Implementasi tersedia | Unggah, validasi, transkode, thumbnail, antrean, kuota, coba ulang dan pencabutan. Pemeriksaan lanjutan — Bucket staging dan kamera fisik. |
| M12 Status operasional | Status destinasi | destinationEditor | status_panel | PartnerPublishingTest | Implementasi tersedia | Perubahan manual, validasi alasan dan visibilitas sesudah perubahan. Pemeriksaan lanjutan — Verifikasi lapangan. |
| M13 Ulasan | Ulasan dan afiliasi | reviewScreen | ecosystem_screen | PublicEcosystemTest | Implementasi tersedia | Rating, afiliasi organisasi, moderasi, agregat dan kepemilikan. Pemeriksaan lanjutan — UAT wisatawan. |
| M14 Event | Konten acara | editorialPage | ecosystem_screen | PublicEcosystemTest | Implementasi tersedia | Draf/terbit, jadwal WIB, penundaan, pembatalan dan arsip. Pemeriksaan lanjutan — Kalender editorial nyata. |
| M15 Berita/budaya | Konten editorial | editorialPage | ecosystem_screen | PublicEcosystemTest | Implementasi tersedia | Revisi privat, sumber, publikasi, media dan akses tamu. Pemeriksaan lanjutan — Tinjauan substansi oleh editor. |
| M16 Kontak eksternal | Kontak dan klik | publicBusiness | business_screen | BusinessMediaTest | Implementasi tersedia | Validasi URL, tautan telepon/WhatsApp dan event klik. Pemeriksaan lanjutan — Aplikasi tujuan pada perangkat. |
| M17 Bantuan | Tiket dan notifikasi | ticketScreen | ecosystem_screen | PublicEcosystemTest | Implementasi tersedia | Pengaduan, catatan privat, transisi, FAQ dan notifikasi per penerima/peran. Pemeriksaan lanjutan — UAT penanganan. |
| M18 Administrasi | Akses administratif | administrationPage | ecosystem_screen | PublicEcosystemTest | Implementasi tersedia | Peran Super Admin dengan MFA, penangguhan dan pemulihan, master, kasus. Pemeriksaan lanjutan — UAT operator admin. |
| M19 Analitik | Agregasi statistik | metricList | ecosystem_screen | PublicEcosystemTest | Implementasi tersedia | Data tayangan, favorit, produk dan klik aktual; isolasi organisasi/wilayah. Pemeriksaan lanjutan — Volume nyata dan SLO. |
| M20 Keamanan/audit | Kebijakan dan jejak audit | administrationPage | ecosystem_screen | PublicEcosystemTest | Implementasi tersedia | Otorisasi, sesi, audit baca-saja, korelasi setiap permintaan dan worker. Pemeriksaan lanjutan — Audit operasional staging. |

M10 adalah referensi historis. Seed baru membatasi peran akun ke Wisatawan, Pokdarwis, UMKM dan Super Admin. Tamu mengakses sumber publik tanpa grant.
