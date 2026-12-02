<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\DestinationResource;
use App\Models\Destination;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FavoriteController
{
    public function index(Request $request)
    {
        $favorites = DB::table('favorites')->where('user_id', $request->user()->id);

        return DestinationResource::collection(
            Destination::published()->whereIn('id', $favorites->select('destination_id'))
                ->with(['region.province', 'category'])->orderBy('name')->orderBy('id')->paginate(20)
        );
    }

    public function show(Request $request, int $destination)
    {
        return ['data' => ['favorite' => $this->favorites($request, $destination)->exists()]];
    }

    public function store(Request $request, int $destination)
    {
        DB::transaction(function () use ($request, $destination) {
            Destination::published()->sharedLock()->findOrFail($destination);
            $added = DB::table('favorites')->insertOrIgnore(['user_id' => $request->user()->id, 'destination_id' => $destination]);
            if ($added) {
                DB::table('destination_activity')->insert(['destination_id' => $destination, 'action' => 'favorit_ditambah']);
            }
        });

        return ['data' => ['favorite' => true]];
    }

    public function destroy(Request $request, int $destination)
    {
        DB::transaction(function () use ($request, $destination) {
            if ($this->favorites($request, $destination)->delete()) {
                DB::table('destination_activity')->insert(['destination_id' => $destination, 'action' => 'favorit_dihapus']);
            }
        });

        return response()->noContent();
    }

    private function favorites(Request $request, int $destination)
    {
        return DB::table('favorites')->where(['user_id' => $request->user()->id, 'destination_id' => $destination]);
    }
}
