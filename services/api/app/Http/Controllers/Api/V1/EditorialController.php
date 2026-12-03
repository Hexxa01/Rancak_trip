<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\EditorialEntry;
use App\Support\EcosystemEvents;
use App\Support\GoogleMapsUrl;
use App\Support\MediaGallery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class EditorialController
{
    private function validateContent(EditorialEntry $entry, array $content, bool $publish): array
    {
        $kind = $entry->kind;
        $required = $publish ? 'required' : 'sometimes|nullable';
        $rules = ['title' => "$required|string|max:180", 'body' => "$required|string|max:20000", 'category' => "$required|string|max:100", 'summary' => 'nullable|string|max:600', 'source' => 'nullable|string|max:1000', 'source_url' => 'nullable|url:https|max:2000', 'author' => 'nullable|string|max:160', 'region_id' => 'nullable|integer|exists:regions,id', 'position' => 'nullable|integer|min:0|max:10000'];
        if ($publish && in_array($kind, ['news', 'culture'])) {
            foreach (['author', 'source', 'summary'] as $key) {
                $rules[$key] = 'required|string|max:1000';
            }
        }
        if ($kind === 'event') {
            $rules += ['start_at' => "$required|date_format:Y-m-d\\TH:i", 'end_at' => "$required|date_format:Y-m-d\\TH:i|after_or_equal:start_at", 'event_status' => "$required|in:scheduled,postponed,cancelled,completed", 'venue' => "$required|string|max:180", 'address' => "$required|string|max:500", 'organizer' => "$required|string|max:160", 'contact' => 'nullable|string|max:180', 'latitude' => 'nullable|numeric|between:-90,90|required_with:longitude', 'longitude' => 'nullable|numeric|between:-180,180|required_with:latitude', 'maps_url' => ['nullable', 'string', 'max:2048', function ($k, $v, $fail) {
                if (! GoogleMapsUrl::isAllowed($v)) {
                    $fail('Tautan Google Maps tidak valid.');
                }
            }]];
        }
        $rules['gallery'] = 'sometimes|array|list|max:30';
        $data = Validator::make($content, $rules)->validate();
        if (! empty($data['category'])) {
            $key = ['kind' => $kind, 'code' => $data['category']];
            DB::table('editorial_categories')->insertOrIgnore($key + ['name' => $data['category'], 'created_at' => now(), 'updated_at' => now()]);
            $category = DB::table('editorial_categories')->where($key)->sharedLock()->firstOrFail();
            abort_if(! $category->active && ($entry->published['category'] ?? null) !== $category->code, 422, 'Kategori ini sudah diarsipkan.');
        }
        $data['gallery'] = MediaGallery::validateFor($entry, $data['gallery'] ?? [], $publish);

        return $data;
    }

    public function directory(Request $r, string $kind)
    {
        $v = $r->validate(['q' => 'nullable|string|max:120', 'region_id' => 'sometimes|integer|min:1', 'category' => 'nullable|string|max:100', 'from' => 'sometimes|date_format:Y-m-d', 'until' => 'sometimes|date_format:Y-m-d', 'upcoming' => 'sometimes|boolean']);
        $q = EditorialEntry::visible()->where('kind', $kind);
        if (! empty($v['q'])) {
            $q->where('published->title', 'ilike', '%'.addcslashes($v['q'], '%_\\').'%');
        }
        foreach (['region_id', 'category'] as $k) {
            if (isset($v[$k])) {
                $q->where("published->$k", (string) $v[$k]);
            }
        }
        if ($kind === 'event') {
            if ($v['upcoming'] ?? false) {
                $q->where('published->event_status', 'scheduled')->where('published->end_at', '>=', now('Asia/Jakarta')->format('Y-m-d\TH:i'));
            }
            if (isset($v['from'])) {
                $q->where('published->end_at', '>=', $v['from'].'T00:00');
            }
            if (isset($v['until'])) {
                $q->where('published->start_at', '<=', $v['until'].'T23:59');
            }
            $q->orderBy('published->start_at');
        } elseif ($kind === 'faq') {
            $q->orderByRaw("COALESCE((published->>'position')::int,0)");
        }

        return $q->orderByDesc('published_at')->orderByDesc('id')->paginate(20)->through(fn ($entry) => $entry->publicData());
    }

    public function publicDetail(string $kind, int $id)
    {
        $entry = EditorialEntry::visible()->where('kind', $kind)->findOrFail($id);
        DB::table('editorial_views')->insert(['entry_id' => $id]);

        return ['data' => $entry->publicData()];
    }

    public function manage(string $kind)
    {
        return EditorialEntry::where('kind', $kind)->orderByDesc('id')->paginate(20);
    }

    public function detail(string $kind, int $id)
    {
        return ['data' => EditorialEntry::where('kind', $kind)->findOrFail($id), 'history' => DB::table('editorial_revisions')->where('entry_id', $id)->orderByDesc('version')->get()];
    }

    public function create(Request $r, string $kind)
    {
        $v = $r->validate(['title' => 'required|string|max:180']);

        return DB::transaction(function () use ($r, $kind, $v) {
            $entry = EditorialEntry::create(['kind' => $kind, 'draft' => $v, 'slug' => Str::slug($v['title']).'-'.Str::uuid(), 'author_id' => $r->user()->id]);
            EcosystemEvents::record($r, 'draf_editorial_dibuat', $kind, $entry->id);

            return response()->json(['data' => $entry->fresh()], 201);
        });
    }

    public function change(Request $r, string $kind, int $id, string $action)
    {
        $v = $r->validate(['version' => 'required|integer|min:1', 'content' => $action === 'draft' ? 'required|array' : 'prohibited']);

        return DB::transaction(function () use ($r, $kind, $id, $action, $v) {
            $entry = EditorialEntry::where('kind', $kind)->lockForUpdate()->findOrFail($id);
            abort_unless($entry->version === $r->integer('version'), 409);
            if ($action === 'draft') {
                $entry->draft = $this->validateContent($entry, array_replace($entry->draft, $v['content']), false);
            }
            if ($action === 'publish') {
                abort_if($entry->moderation_reason !== null, 403);
                $entry->published = $this->validateContent($entry, $entry->draft, true);
                $entry->state = 'published';
                $entry->published_at = now();
                DB::table('editorial_revisions')->insert(['entry_id' => $id, 'actor_id' => $r->user()->id, 'version' => $entry->version + 1, 'content' => json_encode($entry->published, JSON_THROW_ON_ERROR)]);
            }
            if ($action === 'archive') {
                $entry->state = 'archived';
            }
            $entry->version++;
            $entry->save();
            EcosystemEvents::record($r, 'editorial_'.$action, $kind, $id, ['version' => $entry->version]);

            return ['data' => $entry];
        });
    }
}
