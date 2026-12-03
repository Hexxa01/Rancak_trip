<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BusinessEntry extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['draft' => 'array', 'published' => 'array'];
    }

    public function scopeVisible(Builder $q): Builder
    {
        return $q->where('state', 'published')->whereNotNull('published')->whereNull('moderation_reason')
            ->whereIn('organization_id', Organization::where('type', 'UMKM')->whereIn('verification_status', ['ACTIVE', 'APPROVED'])->select('id'))
            ->whereExists(fn ($parent) => $parent->selectRaw('1')->from('business_entries as profile')
                ->whereColumn('profile.organization_id', 'business_entries.organization_id')->where('profile.kind', 'profile')
                ->where('profile.state', 'published')->whereNotNull('profile.published')->whereNull('profile.moderation_reason')->whereNull('profile.deleted_at'));
    }
}
