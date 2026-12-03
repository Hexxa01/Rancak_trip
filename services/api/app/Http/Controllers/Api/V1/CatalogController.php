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
use Illuminate\Validation\ValidationException;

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
        return response()->json(['data' => Category::where('active', true)->orderBy('position')->orderBy('name')->get(['id', 'slug', 'name'])]);
    }

    public function facilities()
    {
        return response()->json(['data' => Facility::where('active', true)->orderBy('position')->orderBy('name')->get(['id', 'slug', 'name'])]);
    }

    public function index(DestinationIndexRequest $request)
    {
        $input = $request->validated();
        $query = Destination::published()->withRatings($input['min_rating'] ?? null)->with(['region.province', 'category']);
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
        if (isset($input['min_price'],$input['max_price']) && $input['min_price'] > $input['max_price']) {
            throw ValidationException::withMessages(['max_price' => 'Harga maksimum terlalu rendah.']);
        }
        if (isset($input['facility'])) {
            $query->whereHas('facilities', fn ($f) => $f->where('slug', $input['facility']));
        }
        foreach (['min_price' => '>=', 'max_price' => '<='] as $field => $op) {
            if (isset($input[$field])) {
                $query->where('indicative_price_idr', $op, $input[$field]);
            }
        }
        if (! empty($input['status'])) {
            $query->where('operation_status', $input['status']);
        }

        return DestinationResource::collection($query->orderBy('name')->orderBy('id')->paginate($input['per_page'] ?? 12)->withQueryString());
    }

    public function map()
    {
        return Destination::published()->whereNotNull('latitude')->whereNotNull('longitude')->orderBy('id')->paginate(50, ['id', 'name', 'latitude', 'longitude']);
    }

    public function contact(int $id)
    {
        Destination::published()->whereNotNull('contact')->findOrFail($id);
        DB::table('destination_activity')->insert(['destination_id' => $id, 'action' => 'kontak_diklik']);

        return response()->noContent();
    }

    public function show(string $id)
    {
        abort_unless(ctype_digit($id) && strlen($id) < 19, 404);

        $dest = Destination::published()->withRatings()->with(['region.province', 'category', 'facilities', 'openingHours'])->findOrFail($id);
        DB::table('destination_activity')->insert(['destination_id' => $id, 'action' => 'detail_dilihat']);

        return new DestinationResource($dest);
    }
}
