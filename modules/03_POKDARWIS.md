# Modul: Pokdarwis Destinasi, Google Maps & status (Fase 3)
- Scope tenant and region in Laravel policies; mobile Pokdarwis dashboard CRUD destination, draft/publish request; Admin Wilayah approval via Flutter mobile.
- Maps: optional draft URL, HTTPS exact allowlist (`maps.google.com`, `www.google.com/maps`, `maps.app.goo.gl`, `goo.gl/maps`); reject lookalikes/unsafe scheme; allow link out only after approval. Avoid SSRF by not fetching arbitrary URLs server side.
- Approved version remains public while change request pending. All decisions logged with actor/reason.
- Status `OPEN`, `TEMPORARILY_CLOSED`, `UNDER_MAINTENANCE`; reason mandatory for non-open, reopen datetime optional; direct publish with change history and last updated. No background auto switching.
- Acceptance: foreign tenant mutation blocked, admin different region cannot approve, URL invalid rejected, new pending maps URL invisible, status update public immediately/audited.
