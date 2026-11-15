# Menjalankan Rancak Trip — fase 1

Monorepo: `apps/mobile` (Flutter Android+iOS), `services/api` (Laravel REST),
PostgreSQL. Fase 1 menyediakan katalog **publik read-only**, bukan login/CRUD admin.
Semua dashboard mobile baru shell; pratinjau debug tidak memberikan izin.

## Menjalankan ulang lingkungan sesi ini

Dependency, key lokal, migrasi dan seed sudah disiapkan. Cukup restart service;
jangan menimpa `.env` atau membuat ulang APP_KEY yang sudah ada:

```sh
docker compose --env-file services/api/.env up -d --wait db api
```

Langkah instalasi awal di bawah dipakai untuk checkout/mesin baru. Untuk Flutter,
pilih device dan API_BASE_URL pada bagian Android/iOS.

## Prasyarat

- Flutter 3.44.0 / Dart 3.12.0 yang dipakai saat implementasi; Android SDK/JDK untuk
  Android. Untuk iOS: macOS, Xcode, simulator/device, CocoaPods bila diminta Flutter.
- PHP >=8.3 dengan mbstring, PDO PostgreSQL, DOM/XML, fileinfo, zip dan Composer 2;
  PostgreSQL >=15. Atau Docker + Compose untuk **API/database**.
- Dependency dikunci di `services/api/composer.lock` dan `apps/mobile/pubspec.lock`.
  `apps/mobile/android` dan `ios` sudah dihasilkan oleh Flutter; tidak perlu create
  ulang. Scaffold asal: `flutter create --platforms=android,ios --org id.rancaktrip
  --project-name rancak_trip apps/mobile`.

## API dan PostgreSQL dengan Docker (opsional)

Dari root repository:

```sh
[ -f services/api/.env ] || cp services/api/.env.example services/api/.env
```

Untuk instalasi baru, isi `DB_PASSWORD` dengan password database lokal Anda, tanpa membagikannya di chat
atau commit. Pertahankan `APP_ENV=local`. Tidak ada akun aplikasi/password bawaan. Jalankan `key:generate` hanya pada
instalasi baru yang APP_KEY-nya masih kosong; pertahankan key pada instalasi lama.
Pada Linux, bila UID/GID bukan 1000, export `LOCAL_UID` / `LOCAL_GID` sesuai pengguna.

```sh
docker compose --env-file services/api/.env build api
docker compose --env-file services/api/.env up -d db
docker compose --env-file services/api/.env run --rm api composer install --prefer-dist --no-interaction
docker compose --env-file services/api/.env run --rm api php artisan key:generate
docker compose --env-file services/api/.env run --rm api php artisan migrate --seed
docker compose --env-file services/api/.env up -d api
curl --noproxy localhost,127.0.0.1 -f http://127.0.0.1:8000/api/v1/health
```

Compose menunggu health database. API `--no-reload` menjaga override `DB_HOST=db`
Compose tetap diteruskan ke proses HTTP. Setelah mengubah `.env`, recreate service
API. Port 5432 dan 8000 hanya dibind pada loopback host; ini development, bukan deploy.
Seeder bisa dijalankan ulang dengan `php artisan db:seed` tanpa menambah duplikat.

Database `rancak_trip_test` dibuat otomatis saat **volume baru** pertama kali
diinisialisasi. Jika volume sudah ada dan database test belum ada, jalankan:

```sh
docker compose --env-file services/api/.env exec db createdb -U rancak rancak_trip_test
```

Sesuaikan `-U` bila DB_USERNAME diubah. Jangan hapus volume berisi data pengguna
untuk membuat test DB. Jangan gunakan `migrate:fresh` pada database nonlokal.

## API tanpa Docker

Buat database lokal `rancak_trip` dan `rancak_trip_test`, berikan izin kepada user DB
lokal. Dari root, copy `.env.example` seperti di atas lalu isi DB_* sesuai instalasi
PostgreSQL. DB_HOST native biasanya `127.0.0.1`.

```sh
cd services/api
composer install --prefer-dist --no-interaction
php artisan key:generate
php artisan migrate --seed
php artisan serve --host=0.0.0.0 --port=8000 --no-reload
```

## Flutter Android

```sh
cd apps/mobile
flutter pub get
flutter devices
flutter run -d <ANDROID_DEVICE_ID> --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1
flutter build apk --debug --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1
```

`10.0.2.2` adalah host dari emulator Android standar. Pada perangkat USB, gunakan
`adb reverse tcp:8000 tcp:8000` dan define `http://127.0.0.1:8000/api/v1`.
Gunakan HTTPS untuk API staging/perangkat lain dan mode rilis. Cleartext Android
hanya di manifest debug; semua permission hanya INTERNET, tanpa lokasi/storage.

## Flutter iOS (di Mac)

```sh
cd apps/mobile
flutter pub get
flutter devices
flutter run -d <IOS_SIMULATOR_ID> --dart-define=API_BASE_URL=http://localhost:8000/api/v1
flutter build ios --simulator --dart-define=API_BASE_URL=http://localhost:8000/api/v1
```

API di Mac harus berjalan atau dapat diakses dari Mac. Untuk iPhone fisik, gunakan
HTTPS dan define host API yang sesuai; jangan gunakan localhost untuk API di mesin
lain. Pengujian/build iOS **belum dijalankan** pada lingkungan Linux ini. Konfigurasi
signing produksi Android/iOS masih fase rilis, bukan siap store.

## Pemeriksaan dan test

API native dari `services/api` (atau prefix dengan `docker compose --env-file
services/api/.env run --rm api` dari root):

```sh
php artisan config:clear
php artisan test
vendor/bin/pint --test
composer validate --strict
```

PHPUnit dipaksa memakai PostgreSQL `rancak_trip_test`, bukan SQLite. Jangan memakai
config cache saat test. Test menggunakan migration database test + transaksi.

Flutter dari `apps/mobile`:

```sh
dart format --output=none --set-exit-if-changed lib test test_live
flutter analyze
flutter test --reporter expanded
# Opsional, API lokal sudah hidup dan seed DEMO tersedia:
flutter test test_live/catalog_api_smoke_test.dart --dart-define=API_BASE_URL=http://localhost:8000/api/v1 --reporter expanded
```

Test offline memakai repository fake terkontrol; smoke opt-in memakai **Dio nyata →
HTTP Laravel → PostgreSQL**. Jika memakai container Flutter terpisah pada jaringan
Compose, ganti base URL menjadi `http://api:8000/api/v1` dan tambahkan alias lokal
`api` ke NO_PROXY/no_proxy proses test. Tidak menonaktifkan TLS untuk endpoint luar.

## Endpoint yang benar-benar tersedia

- GET `/api/v1/health`: query database; 503 jika tidak tersedia.
- GET `/api/v1/regions`, `/categories`, `/facilities`.
- GET `/api/v1/destinations?search=&region_id=&category=&status=&page=&per_page=`.
- GET `/api/v1/destinations/{id}`: 404 untuk draft/pending/nonexistent.

`category` adalah slug, status salah satu OPEN/TEMPORARILY_CLOSED/UNDER_MAINTENANCE.
Halaman default 12, maksimum 50; search nama case-insensitive/literal. Maps hanya
approved+allowlisted; media kosong pada fase 1. Kontrak: `contracts/openapi.json`.
Tiga destinasi DEMO published, satu draft, satu pending. Seluruhnya fiktif, tanpa
koordinat/tautan yang menunjuk tempat nyata. Master wilayah: 19 kabupaten/kota.

## Catatan khusus lingkungan Cloud saat implementasi

PHP/Flutter dipakai melalui container, bukan terpasang native. Image Flutter yang
sudah memuat SDK digunakan karena unduhan artifacts langsung belum diizinkan.
API image dan service Compose sudah disiapkan; jalankan command biasa untuk restart.

Build API di lingkungan dengan proxy CA memakai opsi BuildKit berikut. CA tidak
masuk layer image; mount secret hanya selama apt mengunduh paket bertanda tangan:

```sh
docker build --secret id=cloud_ca,src=/etc/ssl/certs/ca-certificates.crt -t rancak-api:phase1 services/api
```

Untuk Composer di Cloud, pasang combined CA bundle read-only, arahkan
COMPOSER_CAFILE/GIT_SSL_CAINFO ke file mount. Normal `--prefer-dist` membutuhkan
`api.github.com`; instalasi sesi ini memakai `--prefer-source` + native Git HTTPS
karena domain dist belum diizinkan. Verifikasi TLS/checksum tidak dimatikan.

Android/Gradle memerlukan proxy HTTPS warisan environment serta truststore Java
berisi CA sistem dan CA proxy sesi. Simpan konfigurasi ini di luar repo; jangan
commit proxy/kredensial/truststore. Domain artifacts yang ditolak perlu ditambahkan
ke environment settings; status aktual dan batas build dicatat di PROGRESS.md.

## Hasil dan batas fase

Lihat `PROGRESS.md`, `docs/evidence/`, dan `CHANGED_FILES.md`. Tidak melanjutkan fase
2–6. Login/role switch, CRUD dan review admin, update status+audit, upload media,
favorit/itinerary, katalog mitra dan interaksi dikerjakan pada fase masing-masing.
