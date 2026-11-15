# Delivery plan — coding incremental di Codex

**Fase 1 (langsung, bukan audit repo):** scaffold Flutter Android+iOS + Laravel API + PostgreSQL, public destination catalog & detail, master wilayah Sumbar, seed DEMO, Flutter guest UI (Home/Explore/Detail), health check, tests dan README run. Dashboard shell role disiapkan di mobile walau fitur role belum selesai.

**Fase 2:** auth API + Flutter login/register/reset + role switch; traveler favorites dan itinerary; auth/policy/ownership tests.

**Fase 3:** onboarding Pokdarwis, destinasi CRUD scoped, lokasi + Google Maps with approval, status operasi manual + audit, mobile Pokdarwis & mobile Admin review queue (minimal). Persist approved vs draft revision. Tests cross-tenant/cross-region.

**Fase 4:** foto/video upload, thumbnail, secure storage, pending review, approval & video processing; galeri publik dan UI unggah mobile. Tambahkan fitur UMKM & Pemandu katalog/profile multi-role mobile dan API.

**Fase 5:** ulasan non-verified, laporan konten, CS tickets, Admin Wilayah/Super Admin dashboards lengkap, mobile Auditor read-only, notifications minimal.

**Fase 6:** QA security, performance, accessibility, offline graceful, Android test/build, iOS config/build on Mac if available, documentation, beta checklist, review release readiness.

Aturan: **satu fase per request, bukan satu prompt semua fitur**; tiap fase implement code + tests + docs dan stop setelah deliverables. Keputusan tinggi risiko tidak boleh diam-diam diubah.
