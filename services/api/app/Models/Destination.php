<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Destination extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['published_gallery' => 'array', 'draft_content' => 'array', 'is_demo' => 'boolean', 'status_updated_at' => 'immutable_datetime', 'estimated_reopen_at' => 'immutable_datetime', 'latitude' => 'float', 'longitude' => 'float'];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('publication_status', 'PUBLISHED')->whereNotNull('published_version')->whereNull('moderation_reason')->whereHas('organization', fn (Builder $q) => $q->whereIn('verification_status', ['ACTIVE', 'APPROVED']));
    }

    public function visibleReviews(): HasMany
    {
        return $this->hasMany(DestinationReview::class)->whereNull('moderation_reason');
    }

    public function scopeWithRatings(Builder $query, ?float $minimum = null): Builder
    {
        $query->withCount('visibleReviews')->withAvg('visibleReviews', 'rating');
        if ($minimum !== null) {
            $query->whereIn('destinations.id', DestinationReview::query()->select('destination_id')->whereNull('moderation_reason')->groupBy('destination_id')->havingRaw('AVG(rating) >= ?', [$minimum]));
        }

        return $query;
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function facilities(): BelongsToMany
    {
        return $this->belongsToMany(Facility::class, 'destination_facilities')->withTimestamps();
    }

    public function openingHours(): HasMany
    {
        return $this->hasMany(OpeningHour::class)->orderBy('weekday');
    }

    public function statusUpdatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'status_updated_by');
    }
}
