# Build Android Fase 6

ID aplikasi id.rancaktrip.rancak_trip, versi 0.1.0, nomor build 1. Toolchain Flutter 3.44.0 dan Gradle wrapper proyek. Manifest utama memberi izin Internet, menonaktifkan backup aplikasi, dan manifest debug mengizinkan koneksi HTTP emulator.

Dari apps/mobile, jalankan flutter pub get --enforce-lockfile. Tiga perintah berikut lulus dengan kode 0. URL example.invalid hanya untuk verifikasi kompilasi release; ganti dengan HTTPS staging yang disetujui sebelum distribusi.

```sh
flutter build apk --debug --no-pub --dart-define=API_BASE_URL=http://10.0.2.2:3000/api/v1
flutter build apk --release --no-pub --dart-define=API_BASE_URL=https://staging.example.invalid/api/v1
flutter build appbundle --release --no-pub --dart-define=API_BASE_URL=https://staging.example.invalid/api/v1
```

| Artefak relatif terhadap apps/mobile | Ukuran byte | Signing | SHA-256 |
|---|---:|---|---|
| `build/app/outputs/flutter-apk/app-debug.apk` | 170,772,520 | Debug | `953312fd901bc8d99f58c6cee8fee632fffc294fee04de7960eba4c5a1df3b70` |
| `build/app/outputs/flutter-apk/app-release.apk` | 58,845,486 | Tanpa tanda tangan | `26168b4408c663953eaf3a485f6340088a9d382a5a9bacb99a7a8662fd032ede` |
| `build/app/outputs/bundle/release/app-release.aab` | 58,116,123 | Tanpa tanda tangan | `7063e9bc62d1cfca7b190b20f04a91e384de9748abd93477630703eb23f29033` |

Apksigner memverifikasi APK debug. Verifikasi APK release menolak artefak unsigned dan jarsigner melaporkan AAB unsigned. Untuk penandatanganan yang sah, letakkan android/key.properties privat dengan storeFile, storePassword, keyAlias dan keyPassword; storeFile relatif terhadap android/ atau path absolut pada runner. Gunakan keystore yang sudah disetujui pemilik, lalu periksa kembali apksigner verify --verbose dan jarsigner -verify serta identitas sertifikat. Folder build dan material signing berada di luar Git.

Daemon adb berhasil berjalan tanpa perangkat terpasang. Lingkungan Linux ini tidak menyediakan /dev/kvm. Belum ada instalasi, uji kamera, TalkBack atau pengukuran performa perangkat. Setelah perangkat tersedia, pasang APK kandidat, uji perjalanan wisatawan dan pemilik, rotasi, penyimpanan sesi, penolakan izin dan koneksi terputus, lalu rekam bukti tanpa data privat.
