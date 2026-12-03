<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\BusinessEntry;
use App\Models\Organization;
use App\Support\GoogleMapsUrl;
use App\Support\MediaGallery;
use App\Support\PartnerEvents;
use App\Support\TravelerAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class BusinessController
{
    public function organizations(Request $r)
    {
        return ['data' => Organization::whereIn('id', TravelerAccess::grants($r->user())->where('roles.code', 'UMKM')->select('grant.organization_id'))->get()];
    }

    public function manage(Request $r, int $organization)
    {
        OrganizationController::authorized($r, $organization, 'UMKM');

        return BusinessEntry::where('organization_id', $organization)->orderBy('id')->paginate(30);
    }

    public function create(Request $r, int $organization)
    {
        $v = $r->validate(['name' => 'required|string|max:160', 'organization_id' => 'prohibited']);

        return DB::transaction(function () use ($r, $organization, $v) {
            OrganizationController::authorized($r, $organization, 'UMKM');
            $item = BusinessEntry::create(['organization_id' => $organization, 'kind' => 'product', 'draft' => $v]);
            PartnerEvents::record($r, $organization, 'produk_dibuat', details: ['entry' => $item->id]);

            return response()->json(['data' => $item->fresh()], 201);
        });
    }

    public function detail(Request $r, int $organization, int $entry)
    {
        OrganizationController::authorized($r, $organization, 'UMKM');
        $item = BusinessEntry::where('organization_id', $organization)->findOrFail($entry);

        return ['data' => $item, 'history' => DB::table('business_revisions')->where('business_entry_id', $entry)->orderByDesc('version')->get()];
    }

    private function content(BusinessEntry $entry, array $input, bool $publish): array
    {
        $need = $publish ? 'required' : 'sometimes|nullable';
        $rules = ['name' => "$need|string|max:160", 'category' => "$need|in:".implode(',', config('media.categories')), 'description' => "$need|string|max:4000", 'gallery' => 'sometimes|array|list|max:30'];
        if ($entry->kind === 'profile') {
            $number = 'nullable|string|regex:/^[+]?[0-9]{7,16}$/';
            $rules += ['region_id' => "$need|integer|exists:regions,id", 'address' => "$need|string|max:500", 'telephone' => $number, 'whatsapp' => $number, 'hours' => 'nullable|string|max:500', 'latitude' => 'nullable|numeric|between:-90,90|required_with:longitude', 'longitude' => 'nullable|numeric|between:-180,180|required_with:latitude', 'maps_url' => ['nullable', 'string', 'max:2048', function ($k, $v, $fail) {
                if (! GoogleMapsUrl::isAllowed($v)) {
                    $fail('Tautan Google Maps tidak valid.');
                }
            }]];
            if ($publish) {
                $rules['telephone'] .= '|required_without:whatsapp';
            }
        } else {
            $rules += ['price_idr' => 'nullable|integer|min:0|max:2147483647', 'unit' => 'nullable|string|max:32', 'availability' => "$need|in:tersedia,sementara_tidak_tersedia"];
        }
        $data = Validator::make($input, $rules)->validate();
        if (isset($data['price_idr'])) {
            $data['price_idr'] = (int) $data['price_idr'];
        }
        $data['gallery'] = MediaGallery::validateFor($entry, $data['gallery'] ?? [], $publish);

        return $data;
    }

    public function change(Request $r, int $organization, int $entry, string $action)
    {
        $v = $r->validate(['version' => 'required|integer|min:1', 'content' => $action === 'draft' ? 'required|array' : 'prohibited', 'organization_id' => 'prohibited']);

        return DB::transaction(function () use ($r, $organization, $entry, $action, $v) {
            OrganizationController::authorized($r, $organization, 'UMKM');
            $item = BusinessEntry::where('organization_id', $organization)->lockForUpdate()->findOrFail($entry);
            abort_unless($item->version === (int) $v['version'], 409);
            if ($action === 'draft') {
                $content = $this->content($item, array_replace($item->draft, $v['content']), false);
                MediaGallery::recordEdit($r, $item, $item->draft['gallery'] ?? [], $content['gallery']);
                $item->draft = $content;
            }
            if ($action === 'publish') {
                abort_if($item->moderation_reason !== null, 403);
                $item->published = $this->content($item, $item->draft, true);
                $item->published_at = now();
                $item->state = 'published';
                DB::table('business_revisions')->insert(['business_entry_id' => $entry, 'version' => $item->version + 1, 'content' => json_encode($item->published, JSON_THROW_ON_ERROR)]);
            }
            if (in_array($action, ['archive', 'delete'])) {
                $item->state = 'archived';
            }
            if ($action === 'delete') {
                abort_unless($item->kind === 'product', 422);
                $item->deleted_at = now();
            }
            $item->version++;
            $item->save();
            PartnerEvents::record($r, $organization, $item->kind.'.'.$action, details: ['entry' => $entry, 'version' => $item->version], notify: $action !== 'draft');

            return ['data' => $item];
        });
    }

    private function display(BusinessEntry $item): array
    {
        $data = $item->published;
        $data['gallery'] = MediaGallery::publicItems($data['gallery'] ?? []);

        return ['id' => $item->id, 'organization_id' => $item->organization_id, 'kind' => $item->kind] + $data;
    }

    public function directory(Request $r)
    {
        $v = $r->validate(['kind' => 'sometimes|in:profile,product', 'q' => 'nullable|string|max:120', 'region_id' => 'sometimes|integer|min:1', 'organization_id' => 'sometimes|integer|min:1', 'category' => 'sometimes|string|max:80', 'min_price' => 'sometimes|integer|min:0', 'max_price' => 'sometimes|integer|min:0']);
        $q = BusinessEntry::visible()->where('kind', $v['kind'] ?? 'profile');
        if (isset($v['organization_id'])) {
            $q->where('organization_id', $v['organization_id']);
        }
        if (isset($v['region_id'])) {
            $q->whereIn('organization_id', BusinessEntry::where('kind', 'profile')->where('published->region_id', (string) $v['region_id'])->select('organization_id'));
        }
        if (isset($v['category'])) {
            $q->where('published->category', $v['category']);
        }
        if (isset($v['q'])) {
            $q->where('published->name', 'ilike', '%'.addcslashes($v['q'], '%_\\').'%');
        }
        foreach (['min_price' => '>=', 'max_price' => '<='] as $key => $op) {
            if (isset($v[$key])) {
                $q->whereRaw("(published->>'price_idr')::bigint $op ?", [$v[$key]]);
            }
        }

        return $q->orderBy('id')->paginate(20)->through(fn ($item) => $this->display($item));
    }

    public function show(int $entry)
    {
        $item = BusinessEntry::visible()->findOrFail($entry);
        DB::table('business_activity')->insert(['business_entry_id' => $entry, 'action' => 'view']);
        $profile = $item->kind === 'profile' ? $item : BusinessEntry::visible()->where('kind', 'profile')->where('organization_id', $item->organization_id)->firstOrFail();

        return ['data' => $this->display($item), 'contact' => array_intersect_key($profile->published, array_flip(['telephone', 'whatsapp', 'maps_url']))];
    }

    public function contact(int $entry, string $channel)
    {
        $item = BusinessEntry::visible()->findOrFail($entry);
        $profile = BusinessEntry::visible()->where('organization_id', $item->organization_id)->where('kind', 'profile')->firstOrFail();
        $number = $profile->published[$channel] ?? null;
        abort_unless($number, 404);
        DB::table('business_activity')->insert(['business_entry_id' => $entry, 'action' => $channel]);
        $wa = ltrim($number, '+');
        if (str_starts_with($wa, '0')) {
            $wa = '62'.substr($wa, 1);
        }

        return ['data' => ['url' => $channel === 'whatsapp' ? 'https://wa.me/'.$wa : 'tel:'.$number]];
    }

    public function analytics(Request $r, int $organization)
    {
        OrganizationController::authorized($r, $organization, 'UMKM');

        return $this->statistics($organization);
    }

    public function adminAnalytics(int $organization)
    {
        Organization::where('type', 'UMKM')->findOrFail($organization);

        return $this->statistics($organization);
    }

    private function statistics(int $organization): array
    {
        $entries = BusinessEntry::where('organization_id', $organization)->where('kind', 'product');

        return ['products' => $entries->selectRaw('state,count(*) as total')->groupBy('state')->get(),
            'by_entry' => DB::table('business_activity')->whereIn('business_entry_id', BusinessEntry::where('organization_id', $organization)->select('id'))->groupBy('business_entry_id', 'action')->selectRaw('business_entry_id,action,count(*) AS total')->get(),
            'data' => DB::table('business_activity')->whereIn('business_entry_id', BusinessEntry::where('organization_id', $organization)->select('id'))->groupBy('action')->selectRaw('action,count(*) AS total')->get()];
    }
}
