# Provenance master wilayah Sumatera Barat

Sumber yang benar-benar diunduh melalui HTTPS pada implementasi fase 1:
- https://github.com/edwardsamuel/Wilayah-Administratif-Indonesia
- https://raw.githubusercontent.com/edwardsamuel/Wilayah-Administratif-Indonesia/master/csv/provinces.csv
- https://raw.githubusercontent.com/edwardsamuel/Wilayah-Administratif-Indonesia/master/csv/regencies.csv

README upstream mengatribusikan data kepada BPS MFD/MBS, snapshot **11 Januari
2018**. Subset kode provinsi `13` berisi 19 wilayah: 12 kabupaten dan 7 kota.
Nama title-case; `Kota Sawah Lunto` dinormalisasi menjadi `Kota Sawahlunto`.
Tidak ada kabupaten/kota fiktif. Data fiktif hanya destinasi/organisasi berflag DEMO.
Snapshot subset disimpan di `services/api/database/data/sumatera_barat_regions.json`.

**TODO_VERIFY_REGION_DATA:** akses sumber BPS/Kemendagri resmi terkini belum
terverifikasi. Snapshot sekunder ini layak untuk fondasi DEMO, bukan klaim daftar
resmi terbaru. Sebelum rilis, cocokkan 19 kode/nama/tipe dengan rujukan resmi terkini
serta dokumentasikan bila pemetaan kode BPS ke Kemendagri diperlukan.

Atribusi: Badan Pusat Statistik Indonesia; distribusi sekunder oleh Edward Samuel
pada repository di atas. Data upstream berlisensi ODbL 1.0; salinan lisensi ada di
`reference/licenses/region-data-ODbL-1.0.md`. Pertahankan atribusi dan ketentuan
share-alike database saat mendistribusikan dataset turunannya.
