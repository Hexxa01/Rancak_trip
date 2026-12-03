#!/bin/sh
set -eu
# Jalankan dari root repositori pada layanan Compose pengembangan.
compose() {
    if [ -n "${RANCAK_COMPOSE:-}" ]; then
        "$RANCAK_COMPOSE" "$@"
    else
        docker compose --env-file services/api/.env "$@"
    fi
}
database=rancak_migration_check_$(date +%s)
compose exec -T db sh -c 'createdb -U "$POSTGRES_USER" "$1"' sh "$database"
sql(){
 compose exec -T db sh -c 'psql -v ON_ERROR_STOP=1 -X -q -U "$POSTGRES_USER" -d "$1"' sh "$database"
}
set --
for m in services/api/database/migrations/0001* services/api/database/migrations/2026_11* services/api/database/migrations/2026_12_02*; do
 set -- "$@" "--path=database/migrations/${m##*/}"
done
compose exec -T -e DB_DATABASE="$database" api php artisan migrate --no-interaction "$@" --seed
sql <<'SQL'
INSERT INTO users(id,name,email,password,is_active) VALUES(3001,'Pengujian','migrasi@example.test','!',false);
UPDATE destinations SET publication_status='PENDING_REVIEW' WHERE slug='demo-usulan-belum-ditinjau';
INSERT INTO favorites(user_id,destination_id) SELECT 3001,id FROM destinations WHERE slug='demo-taman-imajinasi';
INSERT INTO itineraries(id,user_id,name,start_date,end_date) VALUES (4001,3001,'Uji',current_date,current_date);
INSERT INTO itinerary_days(id,itinerary_id,date) VALUES (5001,4001,current_date);
INSERT INTO itinerary_stops(itinerary_day_id,destination_id,destination_name,position) SELECT 5001,id,name,0 FROM destinations WHERE slug='demo-taman-imajinasi';
INSERT INTO user_roles(user_id,role_id,organization_id,status) SELECT 3001,roles.id,organizations.id,'PENDING' FROM roles CROSS JOIN organizations WHERE roles.code='POKDARWIS' LIMIT 1;
SQL
compose exec -T -e DB_DATABASE="$database" api php artisan migrate --no-interaction
sql <<'SQL'
DO $$
BEGIN
IF (SELECT count(*) FROM destinations WHERE publication_status='PUBLISHED' AND published_version=1)<>3
 OR (SELECT count(*) FROM destination_revisions)<>5
 OR NOT EXISTS (SELECT 1 FROM destinations d JOIN destination_revisions r ON d.id=r.destination_id WHERE d.publication_status='DRAFT' AND r.source_status='PENDING_REVIEW')
 OR NOT EXISTS (SELECT 1 FROM favorites f JOIN itinerary_stops s ON s.destination_id=f.destination_id JOIN destinations d ON d.id=f.destination_id WHERE f.user_id=3001 AND s.itinerary_day_id=5001 AND d.slug='demo-taman-imajinasi')
 OR NOT EXISTS (SELECT 1 FROM user_roles g JOIN users u ON u.id=g.user_id WHERE u.id=3001 AND NOT u.is_active AND g.status='PENDING')
 THEN RAISE EXCEPTION 'Asersi kompatibilitas gagal'; END IF;
END $$;
SQL
echo 'Lulus rekonsiliasi status, histori, akun, grant, favorit dan itinerary'
