# Modul: Galeri foto dan video (Fase 4)
- Pokdarwis upload cover, atmosphere, facility photo JPEG/PNG/WebP <=10 MB; MP4 video <=100MB <=60s; check file content & metadata. Use metadata thumbnails, queue processing (fallback processing state if ffmpeg unavailable).
- Storage safe private pending, public approved only. Single current approved cover, sort order, caption, alt text. Do not autoplay video, show thumbnail on weak networks.
- Maintain previously approved content during pending updates; moderation performed by Admin Wilayah/Super Admin (NO Moderator Konten role).
- Acceptance: bad file type/size/duration rejected, unauthorized upload blocked, pending media hidden, approved visible, reject reason shown, video UI responds to errors and offline.
