<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\BusinessEntry;
use App\Models\Destination;
use App\Models\MediaAsset;
use App\Models\Organization;
use App\Support\PartnerEvents;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ModerationController
{
    public function index(Request $r, string $resource)
    {
        $data = $r->validate(['region_id' => 'sometimes|integer', 'q' => 'nullable|string|max:120']);
        if ($resource === 'audit') {
            return DB::table('partner_events')->orderByDesc('id')->paginate(50);
        }
        $query = $resource === 'organizations' ? Organization::whereIn('type', ['POKDARWIS', 'UMKM']) : Destination::query();
        if (isset($data['region_id'])) {
            $query->where('region_id', $data['region_id']);
        }
        if (isset($data['q'])) {
            $query->where('name', 'ilike', '%'.$data['q'].'%');
        }

        return $query->orderBy('id')->paginate(50);
    }

    public function detail(string $resource, int $id)
    {
        if ($resource === 'organizations') {
            $org = Organization::whereIn('type', ['POKDARWIS', 'UMKM'])->findOrFail($id);

            return ['data' => $org, 'members' => $org->members()->get(['users.id', 'users.is_active'])];
        }

        return ['data' => Destination::findOrFail($id), 'history' => DB::table('destination_revisions')->where('destination_id', $id)->orderByDesc('version')->get(), 'events' => DB::table('partner_events')->where('destination_id', $id)->orderByDesc('id')->get()];
    }

    public function change(Request $r, string $resource, int $id, string $action)
    {
        $data = $r->validate(['reason' => 'required|string|max:500']);

        return DB::transaction(function () use ($r, $resource, $id, $action, $data) {
            if ($resource === 'organizations') {
                $org = Organization::whereIn('type', ['POKDARWIS', 'UMKM'])->lockForUpdate()->findOrFail($id);
                if ($action === 'restore') {
                    abort_unless($org->moderation_reason && $org->verification_status === 'SUSPENDED', 409);
                } else {
                    abort_unless(in_array($org->verification_status, ['ACTIVE', 'APPROVED']), 409);
                }
                $org->update(['verification_status' => $action === 'restore' ? 'ACTIVE' : 'SUSPENDED', 'moderation_reason' => $action === 'restore' ? null : $data['reason']]);
                $organization = $id;
                $destination = null;
            } else {
                $dest = Destination::lockForUpdate()->findOrFail($id);
                $dest->update(['moderation_reason' => $action === 'restore' ? null : $data['reason']]);
                $organization = $dest->organization_id;
                $destination = $id;
            }
            PartnerEvents::record($r, $organization, $resource.'.'.$action, $destination, $data, true);

            return response()->noContent();
        });
    }

    public function catalogIndex(string $resource)
    {
        $q = $resource === 'assets' ? MediaAsset::query() : BusinessEntry::query();

        return $q->orderByDesc('created_at')->paginate(30);
    }

    public function catalogAction(Request $r, string $resource, string $id, string $action)
    {
        $v = $r->validate(['reason' => 'required|string|max:500']);

        return DB::transaction(function () use ($r, $resource, $id, $action, $v) {
            if ($resource === 'assets') {
                abort_unless(Str::isUuid($id), 404);
                $q = MediaAsset::query();
            } else {
                abort_unless(ctype_digit($id) && strlen($id) < 19, 404);
                $q = BusinessEntry::query();
            }
            $item = $q->lockForUpdate()->findOrFail($id);
            $item->update(['moderation_reason' => $action === 'restore' ? null : $v['reason']]);
            PartnerEvents::record($r, $item->organization_id, $resource.'.'.$action, details: ['resource' => $id] + $v, notify: true);

            return response()->noContent();
        });
    }

    public function notifications(Request $r)
    {
        $query = DB::table('partner_notifications as n')->join('partner_events as e', 'e.id', '=', 'n.event_id')->where('n.user_id', $r->user()->id);

        return ['unread' => (clone $query)->whereNull('n.read_at')->count(), 'data' => $query->orderByDesc('n.id')->paginate(30, ['n.id', 'e.action', 'e.created_at', 'n.read_at', DB::raw("e.details->>'reason' as reason")])];
    }

    public function read(Request $r, int $id)
    {
        $count = DB::table('partner_notifications')->where(['id' => $id, 'user_id' => $r->user()->id])->update(['read_at' => now()]);
        abort_unless($count, 404);

        return response()->noContent();
    }
}
