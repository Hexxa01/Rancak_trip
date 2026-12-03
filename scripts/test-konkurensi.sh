#!/usr/bin/env bash
# Dua proses Laravel terpisah menangani PUT favorit yang sama pada fixture lokal baru.
set -euo pipefail
if [[ -n ${RANCAK_COMPOSE:-} ]]; then compose=("$RANCAK_COMPOSE"); else compose=(docker compose --env-file services/api/.env); fi
database="rancak_race_$(date +%s)_$$"
"${compose[@]}" exec -T db sh -c 'createdb -U "$POSTGRES_USER" "$1"' sh "$database"
api=("${compose[@]}" exec -T -e APP_ENV=testing -e DB_DATABASE="$database" api)
"${api[@]}" php artisan migrate --seed --force >/dev/null
bootstrap='require "vendor/autoload.php"; $app=require "bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();'
user=$("${api[@]}" php -r "$bootstrap"'echo App\Models\User::factory()->create()->id;')
request='$request=Illuminate\Http\Request::create("/","PUT"); $request->setUserResolver(fn()=>App\Models\User::findOrFail($argv[1])); $place=App\Models\Destination::published()->firstOrFail(); $result=app(App\Http\Controllers\Api\V1\FavoriteController::class)->store($request,$place->id); exit($result["data"]["favorite"] ? 0 : 1);'
"${api[@]}" php -r "$bootstrap$request" "$user" &
first=$!
"${api[@]}" php -r "$bootstrap$request" "$user" &
second=$!
wait "$first"
wait "$second"
"${api[@]}" php -r "$bootstrap"'$rows=Illuminate\Support\Facades\DB::table("favorites")->count();$events=Illuminate\Support\Facades\DB::table("destination_activity")->where("action","favorit_ditambah")->count();echo "$rows favorit, $events peristiwa\n";exit($rows===1&&$events===1?0:1);'
