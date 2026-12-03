<?php

namespace App\Http\Resources;

use App\Support\GoogleMapsUrl;
use App\Support\MediaGallery;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DestinationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $detail = $this->relationLoaded('openingHours');

        return [
            'rating_count' => $this->when(isset($this->visible_reviews_count), fn () => (int) $this->visible_reviews_count),
            'rating_average' => $this->when(isset($this->visible_reviews_count), fn () => $this->visible_reviews_avg_rating === null ? null : round((float) $this->visible_reviews_avg_rating, 2)),
            'indicative_price_idr' => $this->indicative_price_idr,
            'id' => $this->id, 'name' => $this->name, 'slug' => $this->slug, 'summary' => $this->summary,
            'is_demo' => $this->is_demo, 'publication_status' => $this->publication_status,
            'region' => new RegionResource($this->region),
            'category' => ['id' => $this->category->id, 'slug' => $this->category->slug, 'name' => $this->category->name],
            'operation_status' => $this->operation_status, 'status_reason' => $this->status_reason,
            'estimated_reopen_at' => $this->estimated_reopen_at?->toISOString(),
            'status_updated_at' => $this->status_updated_at?->toISOString(),
            'status_updated_by_role' => $this->status_updated_by_role, 'status_source' => 'MANUAL_BY_MANAGER',
            'contact' => $this->when($detail, $this->contact), 'additional_costs' => $this->when($detail, $this->additional_costs),
            'description' => $this->when($detail, $this->description), 'address' => $this->when($detail, $this->address),
            'latitude' => $this->when($detail, $this->latitude), 'longitude' => $this->when($detail, $this->longitude),
            'google_maps_url' => $this->when($detail, $this->publication_status === 'PUBLISHED' && ($this->published_at || $this->maps_approval_status === 'APPROVED') && GoogleMapsUrl::isAllowed($this->google_maps_url) ? $this->google_maps_url : null),
            'facilities' => $this->whenLoaded('facilities', fn () => $this->facilities->map(fn ($f) => ['id' => $f->id, 'name' => $f->name, 'slug' => $f->slug])),
            'opening_hours' => $this->whenLoaded('openingHours', fn () => $this->openingHours->map(fn ($h) => ['weekday' => $h->weekday, 'opens_at' => $h->opens_at, 'closes_at' => $h->closes_at, 'is_closed' => $h->is_closed])),
            'media' => $this->when($detail, fn () => MediaGallery::publicItems($this->published_gallery ?? [])),
        ];
    }
}
