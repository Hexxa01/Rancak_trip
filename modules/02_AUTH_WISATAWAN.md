# Modul: Auth, role, favorit, itinerary (Fase 2)

**Acuan aktif sejak 2 Desember 2026.** Ikuti [keputusan produk](../DECISIONS.md), [kontrak API](../contracts/openapi.json), [entitas dan alur penerbitan](../docs/handoff/PHASE_03.md) dan [peta jalan](../ROADMAP.md). Pokdarwis menerbitkan sendiri. Super Admin memoderasi setelah terbit. Peran aktif mencakup Wisatawan, Pokdarwis, UMKM dan Super Admin.

## Catatan rancangan awal (historis)
- Register/login/logout/reset email, profile update, token secure mobile, session revoke; authorization policy.
- Multi-role switch explicit; tidak ada admin self-registration/role escalation; roles granted by admin or approved onboarding.
- Favorites per user unique; create/update itinerary multi-day, destinations/day order, notes, private default and optional share token revocable.
- Acceptance: unauthorized 401, cross-user forbidden, duplicate favorite prevented, Flutter login/role/favorites/itinerary tested.
