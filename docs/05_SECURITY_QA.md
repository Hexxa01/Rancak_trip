# Security, privacy, testing, Definition of Done

**Acuan aktif sejak 2 Desember 2026.** Ikuti [keputusan produk](../DECISIONS.md), [kontrak API](../contracts/openapi.json), [entitas dan alur penerbitan](handoff/PHASE_03.md) dan [peta jalan](../ROADMAP.md). Pokdarwis menerbitkan sendiri. Super Admin memoderasi setelah terbit. Peran aktif mencakup Wisatawan, Pokdarwis, UMKM dan Super Admin.

## Catatan rancangan awal (historis)

## Security invariants
RBAC+tenant+region backend enforcement; scopes do not leak cross-region; multi-role active role explicit; least-privilege; passwords hashed, sessions revoked on logout; password reset tokens expire; secure token storage in Flutter. MFA Super Admin recommended before production; initial phase may stub enrollment UX but not claim security complete. HTTPS required in production, request throttling, input and HTML sanitization, safe image/video processing, upload antivirus/scan where infrastructure available, secret management, no PII in logs, audit approvals, privacy consent location optional.

## Review flow
Penting = perubahan tautan Maps, foto/video, info destinasi utama, profil/produk mitra published: review Admin Wilayah or Super Admin. Status manual by Pokdarwis valid and immediately published, with audit. Pending version does not replace approved version. Reject with reason. Preview own draft accessible only authorized owner and admins.

## Tests (required per phase)
- Laravel feature: public list published only, guest auth required, proper JSON error codes, cross-tenant and cross-region 403/404, status reason conditional, manual audit log, Maps allowlist negatives, media invalid bytes/extension rejected, pending media hidden, approve publishes, auditor cannot POST.
- Flutter unit/widget: role routing, guest screen, loading/empty/error states, status label and timestamp, map link button shows only approved URL, gallery photo and video preview, form validation.
- Integration when feasible: API + real PostgreSQL test DB, migration:fresh --seed local/test only, upload fake storage, review/publish, smoke on Android emulator.
- Performance & reliability: paginated search, no 100MB download in list, image thumbnail and lazy load, 60s streaming video.
- Security: malicious URL (`evilgoogle.com`, javascript, HTTP), SVG masquerading as JPEG, IDOR of another tenant, privilege escalation by `role` or `region_id` payload, repeated update race.

## Acceptance per phase
- Code, migrations, seeds and UI actually exist; dependencies installable; no broken imports/routes; env example available.
- `php artisan test`, `flutter analyze`, `flutter test`, plus build/test if platform toolchain available; don't claim tests passed without commands & outputs.
- iOS: config prepared and can be built later on macOS. Never assert iOS success on Windows/Linux.
- `PROGRESS.md`: DONE/PARTIAL/BLOCKED with implementation paths, commands, test counts, deviations/risks, next action. User approves before next phase.

## Release gate
Before publishing: third-party policy, privacy notice, retention/deletion, secure infrastructure, QA on physical Android and iOS, app signing, store requirements, legal review, back-ups, review process and abuse response, data quality of real destinations.
