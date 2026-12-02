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
            DB::table('favorites')->insertOrIgnore(['user_id' => $request->user()->id, 'destination_id' => $destination]);
        });

        return ['data' => ['favorite' => true]];
    }

    public function destroy(Request $request, int $destination)
    {
        $this->favorites($request, $destination)->delete();

        return response()->noContent();
    }

    private function favorites(Request $request, int $destination)
    {
        return DB::table('favorites')->where(['user_id' => $request->user()->id, 'destination_id' => $destination]);
    }
}
