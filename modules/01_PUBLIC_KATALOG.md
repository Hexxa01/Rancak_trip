# Modul: Katalog dan detail destinasi (Fase 1)
- Input data destinations dari seed DEMO dan CRUD admin di fase berikutnya; kabupaten/kota untuk seluruh Sumatera Barat.
- Filter nama/kategori/wilayah/status; sort sederhana; paginated. Public hanya `published`.
- Detail nama, deskripsi, alamat, jam, fasilitas, status manual dan last updated, approved gallery, approved Google Maps URL (jika ada), UMKM/pemandu related nantinya.
- Flutter guest Home, Explore, Detail; progress/empty/error/retry; gunakan dummy/loading bila endpoint belum memuat data.
- Acceptance: migrasi+seed menghasilkan demo labelled `[DEMO]`; list/search/detail API dan Flutter UI bisa dijalankan, guest tidak melihat draft/pending; set tests.
