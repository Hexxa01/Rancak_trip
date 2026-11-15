# Bukti fase 1

Output aktual dari perintah pada lingkungan Cloud, bukan contoh hasil test.
Command dan working directory dijelaskan di `../../README_RUN.md` dan
`../../PROGRESS.md`. File output disalin setelah run akhir; ANSI dihapus untuk
keterbacaan, spasi akhir baris dinormalisasi, dan baris opsi Java lokal
disamarkan pada log Android.

- `api-tests.txt`: PostgreSQL nyata, 32 test / 152 assertion.
- `flutter-checks.txt`: format/analyze + 23 test offline.
- `flutter-live-api.txt`: 1 test opt-in repository Dio → API → PostgreSQL.
- `migrations-initial.txt`, `migrations-repeat.txt`: migrasi/seed dan pengulangan.
- `http-smoke.json`: respons health aktual dan jumlah data endpoint.
- `openapi-response-check.txt`: 8 respons cocok dengan schema response.
- `php-style.txt`, `composer-validate.txt`: pemeriksaan kualitas backend.
- `install-replay.txt`: replay setup yang disimpan ke draft environment.
- `php-version.txt`, `flutter-version.txt`: toolchain yang benar-benar digunakan.
- `android-build.txt`: **gagal**, artifact Flutter ditolak HTTP 403.

Tidak ada hasil iOS atau smoke perangkat karena keduanya belum dijalankan.
