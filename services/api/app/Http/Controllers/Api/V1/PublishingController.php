<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Destination;
use App\Support\GoogleMapsUrl;
use App\Support\MediaGallery;
use App\Support\PartnerEvents;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class PublishingController
{
    private const FIELDS = ['name', 'summary', 'description', 'address', 'region_id', 'category_id', 'latitude', 'longitude', 'google_maps_url', 'indicative_price_idr', 'contact', 'additional_costs'];

    private function validateContent(array $input, bool $publish): array
    {
        $required = $publish ? 'required' : 'sometimes|nullable';
        $rules = [
            'organization_id' => 'prohibited',
            'publication_status' => 'prohibited',
            'moderation_reason' => 'prohibited',
            'operation_status' => 'prohibited',
            'name' => "$required|string|max:200",
            'summary' => "$required|string|max:500",
            'description' => "$required|string|max:12000",
            'address' => "$required|string|max:600",
            'region_id' => "$required|integer|exists:regions,id",
            'category_id' => "$required|integer|exists:categories,id",
            'latitude' => "$required|numeric|between:-90,90",
            'longitude' => "$required|numeric|between:-180,180",
            'indicative_price_idr' => 'nullable|integer|min:0|max:2147483647',
            'additional_costs' => 'nullable|string|max:1000',
            'contact' => 'nullable|string|regex:/^[+0-9 ()-]{6,24}$/',
            'gallery' => 'sometimes|array|list|max:30',
            'facility_ids' => 'sometimes|array|list|max:100',
            'facility_ids.*' => 'integer|distinct|exists:facilities,id',
            'opening_hours' => 'sometimes|array|list|max:7',
            'opening_hours.*' => 'array:weekday,is_closed,opens_at,closes_at',
            'opening_hours.*.weekday' => 'required|integer|between:1,7|distinct',
            'opening_hours.*.is_closed' => 'required|boolean',
            'opening_hours.*.opens_at' => 'nullable|date_format:H:i',
            'opening_hours.*.closes_at' => 'nullable|date_format:H:i',
            'google_maps_url' => ['nullable', 'string', 'max:2048', function ($attribute, $value, $fail) {
                if (! GoogleMapsUrl::isAllowed($value)) {
                    $fail('Tautan Google Maps tidak valid.');
                }
            }]];
        $validator = Validator::make($input, $rules);
        $validator->after(function ($v) use ($input) {
            foreach ((is_array($input['opening_hours'] ?? null) ? $input['opening_hours'] : []) as $i => $day) {
                if (is_array($day) && empty($day['is_closed']) && (empty($day['opens_at']) || empty($day['closes_at']) || $day['opens_at'] >= $day['closes_at'])) {
                    $v->errors()->add("opening_hours.$i", 'Isi jam buka dan tutup yang berurutan.');
                }
            }
        });

        return $validator->validate();
    }

    public function index(Request $r, int $organization)
    {
        OrganizationController::authorized($r, $organization);

        return Destination::where('organization_id', $organization)->orderByDesc('id')->paginate(30);
    }

    private function current(Destination $d): array
    {
        if ($d->draft_content !== null) {
            return $d->draft_content;
        }
        $data = $d->only(self::FIELDS);
        $data['gallery'] = $d->published_gallery ?? [];
        if ($d->maps_approval_status !== 'APPROVED' && ! $d->published_at) {
            $data['google_maps_url'] = null;
        }
        $data['facility_ids'] = $d->facilities()->pluck('facilities.id');
        $data['opening_hours'] = $d->openingHours->map(fn ($h) => ['weekday' => $h->weekday, 'is_closed' => (bool) $h->is_closed, 'opens_at' => $h->opens_at ? substr($h->opens_at, 0, 5) : null, 'closes_at' => $h->closes_at ? substr($h->closes_at, 0, 5) : null])->all();
        $data['facility_ids'] = $data['facility_ids']->all();

        return $data;
    }

    public function create(Request $r, int $organization)
    {
        $r->validate(['content' => 'required|array', 'organization_id' => 'prohibited']);
        $content = $this->validateContent($r->input('content'), false);

        return DB::transaction(function () use ($r, $organization, $content) {
            $org = OrganizationController::authorized($r, $organization);
            abort_if(! empty($content['gallery']), 422);
            $dest = Destination::create(['organization_id' => $organization, 'region_id' => $org->region_id, 'slug' => (string) Str::uuid(), 'name' => $content['name'] ?? 'Draf destinasi', 'summary' => '', 'description' => '', 'address' => '', 'publication_status' => 'DRAFT', 'draft_content' => $content, 'edit_version' => 1]);
            PartnerEvents::record($r, $organization, 'draf_dibuat', $dest->id);

            return response()->json(['data' => $dest], 201);
        });
    }

    private function owned(Request $r, int $organization, int $destination): Destination
    {
        OrganizationController::authorized($r, $organization);

        return Destination::where('organization_id', $organization)->lockForUpdate()->findOrFail($destination);
    }

    public function detail(Request $r, int $organization, int $destination)
    {
        $d = $this->owned($r, $organization, $destination);

        return ['data' => ['destination' => $d, 'content' => $this->current($d), 'history' => DB::table('destination_revisions')->where('destination_id', $destination)->orderByDesc('version')->get(), 'activity' => DB::table('destination_activity')->where('destination_id', $destination)->groupBy('action')->selectRaw('action,count(*) as total')->get(), 'events' => DB::table('partner_events')->where('destination_id', $destination)->orderByDesc('id')->get()]];
    }

    public function change(Request $r, int $organization, int $destination, string $action)
    {
        $r->validate(['version' => 'required|integer|min:1', 'organization_id' => 'prohibited', 'content' => $action === 'draft' ? 'required|array' : 'prohibited']);

        return DB::transaction(function () use ($r, $organization, $destination, $action) {
            $d = $this->owned($r, $organization, $destination);
            abort_unless($d->edit_version === $r->integer('version'), 409, 'Versi berubah. Muat ulang destinasi.');
            $event = match ($action) {
                'draft' => 'draf_diubah','archive' => 'destinasi_diarsipkan','publish' => $d->published_at ? 'perubahan_diterbitkan' : 'destinasi_diterbitkan'
            };
            if ($action === 'draft') {
                $content = $this->validateContent(array_replace($this->current($d), $r->input('content')), false);
                $content['gallery'] = MediaGallery::validateFor($d, $content['gallery'] ?? [], false);
                MediaGallery::recordEdit($r, $d, $this->current($d)['gallery'] ?? [], $content['gallery']);
                $d->draft_content = $content;
            } elseif ($action === 'archive') {
                $d->publication_status = 'ARCHIVED';
            } else {
                abort_if($d->moderation_reason !== null, 403);
                $content = $this->validateContent($this->current($d), true);
                if ($d->latitude != $content['latitude'] || $d->longitude != $content['longitude']) {
                    PartnerEvents::record($r, $organization, 'lokasi_diubah', $destination, ['previous' => [$d->latitude, $d->longitude], 'new' => [$content['latitude'], $content['longitude']]]);
                }
                $d->fill(Arr::only($content, self::FIELDS));
                $d->facilities()->sync($content['facility_ids'] ?? []);
                $d->openingHours()->delete();
                $d->openingHours()->createMany($content['opening_hours'] ?? []);
                $d->draft_content = null;
                $d->publication_status = 'PUBLISHED';
                $d->published_at = now();
                $d->published_gallery = MediaGallery::validateFor($d, $content['gallery'] ?? [], true);
                $d->published_version = $d->edit_version + 1;
                DB::table('destination_revisions')->insert(['destination_id' => $destination, 'version' => $d->edit_version + 1, 'source_status' => 'PUBLISHED', 'content' => json_encode($content, JSON_THROW_ON_ERROR)]);
            }
            $d->edit_version++;
            $d->save();
            PartnerEvents::record($r, $organization, $event, $destination, ['version' => $d->edit_version], $action !== 'draft');

            return ['data' => $d];
        });
    }

    public function status(Request $r, int $organization, int $destination)
    {
        $data = $r->validate(['operation_status' => 'required|in:OPEN,TEMPORARILY_CLOSED,UNDER_MAINTENANCE', 'status_reason' => 'required_unless:operation_status,OPEN|nullable|string|max:500', 'estimated_reopen_at' => 'nullable|date', 'organization_id' => 'prohibited']);

        return DB::transaction(function () use ($r, $organization, $destination, $data) {
            $d = $this->owned($r, $organization, $destination);
            $previous = $d->operation_status;
            $d->update($data + ['estimated_reopen_at' => null, 'status_reason' => null, 'status_updated_at' => now(), 'status_updated_by' => $r->user()->id, 'status_updated_by_role' => 'POKDARWIS']);
            PartnerEvents::record($r, $organization, 'status_operasional_diubah', $destination, ['previous' => $previous] + $data);

            return ['data' => $d];
        });
    }
}
