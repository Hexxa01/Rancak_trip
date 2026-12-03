<?php

namespace App\Models;

use App\Support\MediaGallery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class EditorialEntry extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['draft' => 'array', 'published' => 'array'];
    }

    public function scopeVisible(Builder $q): Builder
    {
        return $q->where('state', 'published')->whereNull('moderation_reason')->whereNotNull('published');
    }

    public function publicData(): array
    {
        $content = $this->published;
        $content['gallery'] = MediaGallery::publicItems($content['gallery'] ?? []);

        return ['id' => $this->id, 'kind' => $this->kind, 'slug' => $this->slug, 'published_at' => $this->published_at] + $content;
    }
}
