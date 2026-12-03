#!/usr/bin/env bash
# Hanya fixture sintetis, basis sumber dan tujuan selalu baru.
set -euo pipefail
umask 077
compose() {
  if [[ -n ${RANCAK_COMPOSE:-} ]]; then "$RANCAK_COMPOSE" "$@"; else docker compose --env-file services/api/.env "$@"; fi
}
nonce=$(date +%s)_$$
source_db="rancak_recovery_src_$nonce"
target_db="rancak_recovery_dst_$nonce"
backup=$(mktemp -d)
db() { compose exec -T db sh -c 'exec "$@" -U "$POSTGRES_USER"' sh "$@"; }
db createdb "$source_db"
db createdb "$target_db"
compose exec -T -e APP_ENV=testing -e DB_DATABASE="$source_db" api php artisan migrate --seed --force >"$backup/migration.log"
# Isi data hanya sesudah basis sumber baru berhasil dibuat.
db psql -X -v ON_ERROR_STOP=1 -d "$source_db" <<'SQL'
INSERT INTO users(id,name,email,password,is_active) VALUES(5001,'Penguji','recovery@example.test','!',false);
INSERT INTO user_roles(user_id,role_id,status) SELECT 5001,id,'APPROVED' FROM roles WHERE code='WISATAWAN';
INSERT INTO favorites(user_id,destination_id) SELECT 5001,min(id) FROM destinations;
INSERT INTO itineraries(user_id,name,start_date,end_date) VALUES(5001,'Perjalanan sintetis',current_date,current_date);
INSERT INTO destination_reviews(id,user_id,destination_id,rating,body) SELECT 5001,5001,min(id),4,'Uji' FROM destinations;
INSERT INTO organizations(id,code,name,type,region_id,verification_status) SELECT 5001,'recovery-umkm','UMKM sintetis','UMKM',min(id),'ACTIVE' FROM regions;
INSERT INTO business_entries(id,organization_id,kind,draft,published,state) VALUES(5001,5001,'profile','{}','{}','published'),(5002,5001,'product','{}',NULL,'draft');
INSERT INTO media_assets(id,user_id,business_entry_id,organization_id,request_id,status,format,bytes,expires_at) VALUES('00000000-0000-4000-8000-000000000001',5001,5001,5001,gen_random_uuid(),'ready','jpg',4,now());
INSERT INTO support_tickets(number,user_id,category,subject,description) VALUES(gen_random_uuid(),5001,'teknis','Uji','Data sintetis');
INSERT INTO moderation_cases(id,resource_type,resource_id) VALUES(5001,'review','5001');
INSERT INTO content_reports(case_id,user_id,category,description) VALUES(5001,5001,'lainnya','Uji');
INSERT INTO security_audits(user_id,event) VALUES(5001,'uji_pemulihan');
SQL
asset=00000000-0000-4000-8000-000000000001
mkdir -p "$backup/source/media/$asset" "$backup/restore"
for variant in original thumbnail content; do printf 'DEMO' >"$backup/source/media/$asset/$variant"; done
archive="$backup/arsip"
bash scripts/cadangkan-lokal.sh "$source_db" "$backup/source/media" "$archive"
(cd "$archive" && sha256sum -c manifest.sha256)
start=$(date +%s%N)
db pg_restore --single-transaction --exit-on-error -d "$target_db" <"$archive/database.dump"
tar -C "$backup/restore" -xf "$archive/media.tar"
restored_asset=$(db psql -XAt -d "$target_db" -c "SELECT id FROM media_assets WHERE business_entry_id=5001")
for variant in original thumbnail content; do cmp "$backup/source/media/$asset/$variant" "$backup/restore/$restored_asset/$variant"; done
echo "Pemulihan basis dan media: $(( ($(date +%s%N) - start) / 1000000 )) ms"
for database in "$source_db" "$target_db"; do
  db psql -XAt -v ON_ERROR_STOP=1 -d "$database" -c "SELECT (SELECT count(*) FROM migrations),count(*),md5(string_agg(row_to_json(d)::text,'|' ORDER BY id)),(SELECT count(*) FROM pg_constraint WHERE contype='f') FROM destinations d HAVING count(*)>0" >"$backup/$database.result"
  for table in users user_roles organizations destinations destination_revisions favorites itineraries destination_reviews business_entries media_assets support_tickets content_reports security_audits; do
    db psql -XAt -v ON_ERROR_STOP=1 -d "$database" -c "SELECT count(*),md5(string_agg(row_to_json(t)::text,'|' ORDER BY row_to_json(t)::text)) FROM $table t HAVING count(*)>0" >"$backup/$database.$table"
    test -s "$backup/$database.$table"
    cat "$backup/$database.$table" >>"$backup/$database.result"
  done
done
test -s "$backup/$source_db.result"
cmp "$backup/$source_db.result" "$backup/$target_db.result"
echo "Pemulihan cocok (migrasi, destinasi, sidik data, FK): $(head -1 "$backup/$target_db.result")"
