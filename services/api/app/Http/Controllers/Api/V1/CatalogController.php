<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\DestinationIndexRequest;
use App\Http\Resources\DestinationResource;
use App\Http\Resources\RegionResource;
use App\Models\Category;
use App\Models\Destination;
use App\Models\Facility;
use App\Models\Region;
use Illuminate\Support\Facades\DB;

class CatalogController extends Controller
{
    public function health()
    {
        try {
            DB::select('SELECT 1');
        } catch (\Throwable) {
            return response()->json(['message' => 'Database belum tersedia.', 'code' => 'SERVICE_UNAVAILABLE', 'errors' => (object) []], 503);
        }

        return response()->json(['data' => ['status' => 'ok', 'database' => 'ok', 'service' => 'rancak-trip-api', 'api_version' => 'v1']]);
    }

    public function regions()
    {
        return RegionResource::collection(Region::with('province')->orderBy('regency_code')->get());
    }

    public function categories()
    {
        return response()->json(['data' => Category::orderBy('name')->get(['id', 'slug', 'name'])]);
    }

    public function facilities()
    {
        return response()->json(['data' => Facility::orderBy('name')->get(['id', 'slug', 'name'])]);
    }

    public function index(DestinationIndexRequest $request)
    {
        $input = $request->validated();
        $query = Destination::published()->with(['region.province', 'category']);
        if (! empty($input['search'])) {
            $term = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim($input['search']));
            $query->where('name', 'ilike', '%'.$term.'%');
        }
        if (! empty($input['region_id'])) {
            $query->where('region_id', $input['region_id']);
        }
        if (! empty($input['category'])) {
            $query->whereHas('category', fn ($q) => $q->where('slug', $input['category']));
        }
        if (! empty($input['status'])) {
            $query->where('operation_status', $input['status']);
        }

        return DestinationResource::collection($query->orderBy('name')->orderBy('id')->paginate($input['per_page'] ?? 12)->withQueryString());
    }

    public function show(string $id)
    {
        abort_unless(ctype_digit($id) && strlen($id) < 19, 404);

        return new DestinationResource(Destination::published()->with(['region.province', 'category', 'facilities', 'openingHours'])->findOrFail($id));
    }
}
