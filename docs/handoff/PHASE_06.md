# Serah terima Fase 6

Basis pengerjaan adalah work pada 95c77fc78d6f226728df3c80be99f7e0f528b657. Riwayat memuat fondasi ed91186, sistem desain 9034a24, autentikasi 9b4246a, Pokdarwis 61260ea, media/UMKM 1b5145c dan ekosistem publik 95c77fc. Checkout awal bersih. Perubahan fase ini mencakup QA dan kesiapan rilis.

| Pemilik pekerjaan | Dokumen dan bukti |
|---|---|
| QA dan pengembang | [Pengujian](../test-reports/PHASE_06.md), [matriks modul](../qa/MODULE_COMPLETION_MATRIX.md), [defect](../qa/DEFECT_REGISTER.md), [aksesibilitas](../accessibility/ACCESSIBILITY_REPORT.md) |
| Keamanan dan operasional | [Audit](../security/FINAL_SECURITY_AUDIT.md), [performa](../performance/BENCHMARK_REPORT.md), [pemulihan](../recovery/BACKUP_RESTORE_REPORT.md), [rollback](../release/ROLLBACK_GUIDE.md) |
| Pengelola platform | [Android](../release/ANDROID_BUILD_GUIDE.md), [iOS](../release/IOS_BUILD_GUIDE.md), [staging](../release/STAGING_GUIDE.md), [kendala](../release/KNOWN_ISSUES.md) |
| Pemilik produk dan pengguna | [Skenario penerimaan](../uat/UAT_TEST_CASES.md), [panduan per peran](../user-guide/PANDUAN.md), [checklist beta](../release/BETA_CHECKLIST.md), [gerbang keputusan](../release/RELEASE_READINESS_REPORT.md) |

Untuk mereproduksi hasil gunakan PostgreSQL dan worker dalam panduan pengembangan. Jalankan tes backend hanya pada rancak_trip_test; E2E browser menggunakan rancak_trip_e2e. Script konkurensi dan recovery membuat basis baru untuk setiap latihan. Checksum artefak Android tercantum dalam panduan Android. File binary, arsip basis data dan material signing berada di luar repositori.

Pemilik produk menentukan calon penguji UAT dan platform beta. Operator menyiapkan staging HTTPS, kredensial terpisah, akses media, email, Maps dan monitoring. Tim mobile memerlukan perangkat nyata, Mac/Xcode dan signing yang sah. Sebelum membuka beta jalankan alur dengan konfigurasi staging dari artefak yang sama dengan yang akan dibagikan. Semua keputusan distribusi dan produksi tetap memerlukan persetujuan.
