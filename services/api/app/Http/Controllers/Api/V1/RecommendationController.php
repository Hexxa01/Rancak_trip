<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\DestinationResource;
use App\Models\Destination;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class RecommendationController
{
    public function __invoke(Request $request)
    {
        $filters = $request->validate([
            'region_id' => 'sometimes|integer|min:1|max:2147483647',
            'category' => 'sometimes|string|max:80',
            'facility' => 'sometimes|string|max:80',
            'min_price' => 'sometimes|integer|min:0|max:2147483647',
            'max_price' => 'sometimes|integer|min:0|max:2147483647',
            'min_rating' => 'sometimes|numeric|between:1,5',
            'budget' => 'sometimes|integer|min:0|max:2147483647',
            'status' => 'sometimes|in:OPEN,TEMPORARILY_CLOSED,UNDER_MAINTENANCE',
            'per_page' => 'sometimes|integer|min:1|max:50',
        ]);
        if (isset($filters['min_price'], $filters['max_price']) && $filters['min_price'] > $filters['max_price']) {
            throw ValidationException::withMessages(['max_price' => 'Harga maksimum harus setidaknya sama dengan harga minimum.']);
        }
        $query = Destination::published()->withRatings($filters['min_rating'] ?? null)->with(['region.province', 'category'])
            ->where('operation_status', $filters['status'] ?? 'OPEN');
        if (isset($filters['region_id'])) {
            $query->where('region_id', $filters['region_id']);
        }
        foreach (['category' => 'category', 'facility' => 'facilities'] as $filter => $relation) {
            if (isset($filters[$filter])) {
                $query->whereHas($relation, fn ($related) => $related->where('slug', $filters[$filter]));
            }
        }
        foreach (['min_price' => '>=', 'max_price' => '<=', 'budget' => '<='] as $filter => $operator) {
            if (isset($filters[$filter])) {
                $query->where('indicative_price_idr', $operator, $filters[$filter]);
            }
        }

        return DestinationResource::collection($query->orderByRaw('visible_reviews_avg_rating DESC NULLS LAST')->orderBy('name')->orderBy('id')->paginate($filters['per_page'] ?? 12)->withQueryString());
    }
}
