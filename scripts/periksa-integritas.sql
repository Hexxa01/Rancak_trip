-- Baca pada basis QA atau replika yang diizinkan. Hasil adalah jumlah anomali.
BEGIN TRANSACTION READ ONLY;
SELECT 'koordinat' AS pemeriksaan, count(*) AS temuan FROM destinations
WHERE latitude NOT BETWEEN -90 AND 90 OR longitude NOT BETWEEN -180 AND 180 OR (latitude IS NULL) <> (longitude IS NULL)
UNION ALL SELECT 'harga_negatif', count(*) FROM destinations WHERE indicative_price_idr < 0
UNION ALL SELECT 'ulasan_ganda', count(*) FROM (SELECT user_id,destination_id FROM destination_reviews WHERE deleted_at IS NULL GROUP BY user_id,destination_id HAVING count(*)>1) duplikat
UNION ALL SELECT 'rating', count(*) FROM destination_reviews WHERE rating NOT BETWEEN 1 AND 5
UNION ALL SELECT 'induk_media', count(*) FROM media_assets WHERE num_nonnulls(editorial_entry_id,business_entry_id,destination_id)<>1
UNION ALL SELECT 'tanggal_itinerary', count(*) FROM itineraries WHERE end_date<start_date
UNION ALL SELECT 'hari_itinerary', count(*) FROM itinerary_days d JOIN itineraries i ON i.id=d.itinerary_id WHERE d.date NOT BETWEEN i.start_date AND i.end_date
UNION ALL SELECT 'grant_organisasi', count(*) FROM user_roles g JOIN roles r ON r.id=g.role_id JOIN organizations o ON o.id=g.organization_id WHERE r.code IN ('UMKM','POKDARWIS') AND r.code<>o.type
UNION ALL SELECT 'revisi_terbit', count(*) FROM destinations d WHERE published_version>0 AND NOT EXISTS (SELECT 1 FROM destination_revisions r WHERE r.destination_id=d.id AND r.version=d.published_version)
UNION ALL SELECT 'constraint_belum_valid', count(*) FROM pg_constraint WHERE connamespace='public'::regnamespace AND NOT convalidated;
COMMIT;
