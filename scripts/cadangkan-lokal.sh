#!/usr/bin/env bash
# Pencadangan PostgreSQL dan media pada disk lokal. Jalankan dari akar repositori.
set -euo pipefail
umask 077
if [[ $# != 3 ]]; then echo "Pemakaian: $0 NAMA_DATABASE DIREKTORI_MEDIA DIREKTORI_CADANGAN_BARU" >&2; exit 2; fi
database=$1
media=$(realpath -e -- "$2")
destination=$(realpath -m -- "$3")
[[ "$database" =~ ^[a-zA-Z_][a-zA-Z0-9_]*$ && -d "$media" ]] || exit 2
case "$destination/" in "$media/"*) echo 'Pisahkan direktori cadangan dari media.' >&2; exit 2;; esac
mkdir -m 700 -- "$destination"
if [[ -n ${RANCAK_COMPOSE:-} ]]; then compose=("$RANCAK_COMPOSE"); else compose=(docker compose --env-file services/api/.env); fi
"${compose[@]}" exec -T db sh -c 'exec pg_dump -U "$POSTGRES_USER" -Fc --dbname="$1"' sh "$database" >"$destination/database.dump"
tar -C "$media" -cf "$destination/media.tar" .
date -u +%Y-%m-%dT%H:%M:%SZ >"$destination/created_at_utc"
(cd "$destination" && sha256sum database.dump media.tar created_at_utc > manifest.tmp && mv manifest.tmp manifest.sha256)
