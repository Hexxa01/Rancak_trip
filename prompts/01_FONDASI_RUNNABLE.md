# FASE 1 — LANGSUNG BUILD: fondasi + katalog publik

Kerjakan source nyata di repository kosong. Baca semua docs sebelum memulai, ikuti AGENTS.md.

1. Scaffold `apps/mobile` dengan Flutter Android **dan iOS** dan `services/api` dengan Laravel; set `.gitignore` secret/build, `.env.example`, `README_RUN.md`. Setup PostgreSQL local (documented; optional docker compose), Laravel health check.
2. Migrasi awal user, roles/assignments, regions, organizations, destinations, categories/facilities and key operational columns to support future phases. Model relationships & factories. Seed provinsi/kabupaten-kota Sumbar memakai data valid yang tersedia; bila tidak dapat diverifikasi, simpan placeholder clear `TODO_VERIFY_REGION_DATA`, jangan mengarang. Seed beberapa destinasi fiktif `[DEMO]` is_demo=true, published flag for public testing. **Tidak ada** booking/payment tables.
3. Public API `/api/v1/health`, `/regions`, `/destinations`, `/destinations/{id}` with pagination/filter + resources, validation and automated tests.
4. Flutter routing public pages: splash/home, explore filters/search, detail (name/region/description, placeholder status, map button conditional), loading/empty/error/retry. Create **role-aware mobile dashboard shells** for all roles to be populated later, not admin web dashboard.
5. Basic Material 3 theme, localization Indonesian strings, API configuration via build-time define, dependency injection/state management consistent. Provide `flutter create` platforms android,ios.
6. Run actual commands (or list unavailable toolchain blockers): Laravel test, migrate/seed, Flutter format/analyze/test and Android build if installed. Do NOT mark iOS build passed unless tested on macOS.
7. Write `PROGRESS.md` with true results, `README_RUN.md`, `IMPLEMENTATION_PLAN.md` to contextualize subsequent phases.

**STOP** when phase 1 code + test/report delivered. Do not start phase 2 without approval.
