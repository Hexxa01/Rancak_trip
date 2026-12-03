# Mobile UX / screen map for Android and iOS

**Acuan aktif sejak 2 Desember 2026.** Ikuti [keputusan produk](../DECISIONS.md), [kontrak API](../contracts/openapi.json), [entitas dan alur penerbitan](handoff/PHASE_03.md) dan [peta jalan](../ROADMAP.md). Pokdarwis menerbitkan sendiri. Super Admin memoderasi setelah terbit. Peran aktif mencakup Wisatawan, Pokdarwis, UMKM dan Super Admin.

## Catatan rancangan awal (historis)

All of the following are **Flutter app screens**, not Laravel Blade dashboards.

## Guest & traveler
`Splash > Onboarding (optional) > Home > Explore (list/map optional) > Destination Details > Gallery / Operational Status / Maps external > UMKM / Guides`.
Login/Register/Reset -> `Home / Explore / Favorites / Itinerary / Profile`; use bottom navigation for traveler, role drawer/menu for operator.

## Pokdarwis
`Role Switch > Dashboard Pokdarwis > Destinasi Saya > Tambah/Edit > [Info Umum | Lokasi & Google Maps | Jam & Fasilitas | Status Operasional | Galeri Foto & Video | Pratinjau & Kirim] > Riwayat Review`.
- Maps input paste HTTPS link, show validation error, preview/open external link.
- Galeri: thumbnail + image/video picker, photo category, preview, reorder, cover selector, progress, rejected reasons, pending/approved status. Media not autoplay.
- Status: exactly 3 choices, reason conditional required, reopen date optional, prominent 'data diperbarui manual oleh pengelola', confirm and show timestamp.

## UMKM, guide, CS, admin, auditor
- UMKM dashboard: profile & catalog CRUD, price info with label 'Informasi, bukan transaksi'.
- Guide dashboard: bio/area/languages/service information CRUD; no request-to-book.
- CS dashboard: ticket queues, detail, replies, escalation.
- Admin Wilayah dashboard: assigned region overview, review queue, reasoned approval, content reports, organizations/destinations list. Region filter cannot bypass scope.
- Super Admin dashboard: all region overview, account/role administration, master data, approvals, audit and backup status.
- Auditor dashboard: audit viewer/read-only aggregates; no edit or approval controls.

## Visual and accessibility
Bahasa Indonesia first. Design system theme with token colors and typography (placeholders can be replaced with user branding), accessible contrast, labels not only icons, tappable 44–48dp targets, keyboard-safe forms, device screen 360dp+, loading/error/empty offline states, pagination/infinite loading, minimal data on slow cellular connections.

## Publication UI
Show status tags: DRAFT, PENDING_REVIEW, APPROVED, REJECTED, PUBLISHED, ARCHIVED where applicable. Separate live approved vs pending changes to avoid accidentally showing unapproved content. Admin sees before/after diff when possible.
