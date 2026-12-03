<?php

namespace App\Support;

use App\Models\BusinessEntry;
use App\Models\Destination;
use App\Models\EditorialEntry;
use App\Models\MediaAsset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class MediaGallery
{
    public static function validateFor(Destination|BusinessEntry|EditorialEntry $parent, array $gallery, bool $publish): array
    {
        Validator::make(['gallery' => $gallery], ['gallery' => 'array|list|max:30', 'gallery.*' => 'array:id,caption,alt,cover', 'gallery.*.id' => 'required|uuid|distinct', 'gallery.*.caption' => 'nullable|string|max:400', 'gallery.*.alt' => 'nullable|string|max:200', 'gallery.*.cover' => 'sometimes|boolean'])->validate();
        $col = $parent instanceof EditorialEntry ? 'editorial_entry_id' : ($parent instanceof Destination ? 'destination_id' : 'business_entry_id');
        $ids = array_column($gallery, 'id');
        $q = MediaAsset::where($col, $parent->id)->where('organization_id', $parent->organization_id)->whereIn('id', $ids);
        if ($publish) {
            $q->where('status', 'ready')->whereNull('moderation_reason');
        }
        $assets = $q->orderBy('id')->sharedLock()->get()->keyBy('id');
        if (count($ids) !== $assets->count() || collect($gallery)->where('cover', true)->count() > 1) {
            throw ValidationException::withMessages(['gallery' => 'Media harus tersedia untuk konten ini dengan paling banyak satu sampul.']);
        }
        foreach ($gallery as $item) {
            if (! empty($item['cover']) && $assets[$item['id']]->format === 'mp4') {
                throw ValidationException::withMessages(['gallery' => 'Pilih foto untuk sampul.']);
            }
        }

        return $gallery;
    }

    public static function recordEdit(Request $request, Destination|BusinessEntry $parent, array $before, array $after): void
    {
        if ($before === $after) {
            return;
        }
        $summarize = static fn (array $items) => [
            'order' => array_column($items, 'id'),
            'cover' => collect($items)->firstWhere('cover', true)['id'] ?? null,
        ];
        PartnerEvents::record($request, $parent->organization_id, 'galeri_draf_diubah',
            $parent instanceof Destination ? $parent->id : null,
            ['parent_id' => $parent->id, 'parent_type' => $parent instanceof Destination ? 'destination' : $parent->kind,
                'previous' => $summarize($before), 'new' => $summarize($after)]);
    }

    public static function publicItems(array $gallery): array
    {
        if ($gallery === []) {
            return [];
        }

        $assets = MediaAsset::whereIn('id', array_column($gallery, 'id'))->where('status', 'ready')->whereNull('moderation_reason')->get()->keyBy('id');
        $items = [];
        foreach ($gallery as $item) {
            if (! $asset = $assets->get($item['id'])) {
                continue;
            }
            $url = '/api/v1/media/'.$asset->id;
            $items[] = $item + ['type' => $asset->format === 'mp4' ? 'video' : 'image', 'thumbnail' => $url.'/thumbnail', 'url' => $url.'/content', 'width' => $asset->width, 'height' => $asset->height, 'duration' => $asset->duration];
        }

        return $items;
    }

    public static function visible(MediaAsset $asset): bool
    {
        if ($asset->status !== 'ready' || $asset->moderation_reason !== null) {
            return false;
        }
        if ($asset->editorial_entry_id) {
            $gallery = EditorialEntry::visible()->find($asset->editorial_entry_id)?->published['gallery'] ?? [];
        } else {
            $gallery = $asset->destination_id ? Destination::published()->find($asset->destination_id)?->published_gallery : (BusinessEntry::visible()->find($asset->business_entry_id)?->published['gallery'] ?? []);
        }

        return in_array($asset->id, array_column($gallery ?? [], 'id'), true);
    }
}
