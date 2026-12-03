<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\BusinessEntry;
use App\Models\Destination;
use App\Models\MediaAsset;
use App\Models\Organization;
use App\Support\PartnerEvents;
use App\Support\TravelerAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ModerationController
{
    public function index(Request $r, string $resource)
    {
        $data = $r->validate(['category_id' => 'sometimes|integer', 'organization_id' => 'sometimes|integer', 'publication_status' => 'sometimes|in:DRAFT,PUBLISHED,ARCHIVED', 'operation_status' => 'sometimes|in:OPEN,TEMPORARILY_CLOSED,UNDER_MAINTENANCE', 'restricted' => 'sometimes|boolean', 'region_id' => 'sometimes|integer', 'q' => 'nullable|string|max:120']);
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

        if ($resource === 'destinations') {
            foreach (['category_id', 'organization_id', 'publication_status', 'operation_status'] as $k) {
                if (isset($data[$k])) {
                    $query->where($k, $data[$k]);
                }
            }
        }
        if (isset($data['restricted'])) {
            $query->whereNull('moderation_reason', 'and', $r->boolean('restricted'));
        }

        return $query->orderBy('id')->paginate(50);
    }

    public function detail(string $resource, int $id)
    {
        if ($resource === 'organizations') {
            $org = Organization::whereIn('type', ['POKDARWIS', 'UMKM'])->findOrFail($id);

            return ['data' => $org, 'events' => DB::table('partner_events')->where('organization_id', $id)->orderByDesc('id')->limit(30)->get(), 'destinations_count' => Destination::where('organization_id', $id)->count(), 'catalog_count' => BusinessEntry::where('organization_id', $id)->count(), 'members' => $org->members()->get(['users.id', 'users.is_active'])];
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

    public function catalogIndex(Request $r, string $resource)
    {
        $q = $resource === 'assets' ? MediaAsset::query() : BusinessEntry::query();

        $v = $r->validate(['organization_id' => 'sometimes|integer', 'region_id' => 'sometimes|integer', 'restricted' => 'sometimes|boolean', 'status' => 'sometimes|string|max:50', 'kind' => 'sometimes|in:profile,product', 'category' => 'sometimes|string|max:100', 'target' => 'sometimes|in:destination,entry,editorial']);
        if (isset($v['region_id'])) {
            $q->whereIn('organization_id', Organization::where('region_id', $v['region_id'])->select('id'));
        }
        if (isset($v['organization_id'])) {
            $q->where('organization_id', $v['organization_id']);
        }
        if (isset($v['restricted'])) {
            $q->whereNull('moderation_reason', 'and', $r->boolean('restricted'));
        }
        if (isset($v['status'])) {
            $q->where($resource === 'assets' ? 'status' : 'state', $v['status']);
        }
        if ($resource === 'entries') {
            foreach (['kind', 'category'] as $k) {
                if (isset($v[$k])) {
                    $q->where($k === 'kind' ? 'kind' : 'draft->category', $v[$k]);
                }
            }
        }
        if ($resource === 'assets' && isset($v['target'])) {
            $q->whereNotNull(['destination' => 'destination_id', 'entry' => 'business_entry_id', 'editorial' => 'editorial_entry_id'][$v['target']]);
        }

        return $q->orderByDesc('created_at')->paginate(30);
    }

    public function catalogDetail(string $resource, string $id)
    {
        if ($resource === 'assets') {
            abort_unless(Str::isUuid($id), 404);

            return ['data' => MediaAsset::findOrFail($id)];
        }
        abort_unless(ctype_digit($id) && strlen($id) < 19, 404);

        return ['data' => BusinessEntry::findOrFail($id)];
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
            PartnerEvents::record($r, $item->organization_id, $resource.'.'.$action, details: ['resource_type' => $resource === 'assets' ? 'media' : $item->kind, 'resource_id' => $id, 'resource' => $id] + $v, notify: true);

            return response()->noContent();
        });
    }

    private function visibleNotifications(Request $r)
    {
        $user = $r->user()->id;
        $role = TravelerAccess::role($r);

        return DB::table('partner_notifications as n')
            ->join('partner_events as e', 'e.id', '=', 'n.event_id')
            ->where('n.user_id', $user)
            ->where(fn ($q) => $q->whereNull('n.target_role')->orWhere('n.target_role', $role))
            ->where(function ($scope) use ($user, $role) {
                $scope->whereNull('e.organization_id')->orWhereExists(function ($membership) use ($user, $role) {
                    $membership->selectRaw('1')->from('organization_members as m')
                        ->join('organizations as o', 'o.id', '=', 'm.organization_id')
                        ->whereColumn('m.organization_id', 'e.organization_id')->where('m.user_id', $user)->where('m.active', true)
                        ->where(fn ($type) => $type->where('o.type', $role)->orWhereIn('e.action', ['peran_diaktifkan', 'organizations.restrict', 'organizations.restore']));
                });
            });
    }

    public function notifications(Request $r)
    {
        $query = $this->visibleNotifications($r);

        return ['unread' => (clone $query)->whereNull('n.read_at')->count(), 'data' => $query->orderByDesc('n.id')->paginate(30, ['n.id', 'e.action', DB::raw("e.details->>'resource_type' as category"), DB::raw("e.details->>'resource_id' as resource_id"), 'e.created_at', 'n.read_at', DB::raw("e.details->>'reason' as reason")])];
    }

    public function readAll(Request $r)
    {
        DB::table('partner_notifications')->whereIn('id', $this->visibleNotifications($r)->select('n.id'))->whereNull('read_at')->update(['read_at' => now()]);

        return response()->noContent();
    }

    public function read(Request $r, int $id)
    {
        $count = DB::table('partner_notifications')->where('id', $id)->whereIn('id', $this->visibleNotifications($r)->select('n.id'))->update(['read_at' => now()]);
        abort_unless($count, 404);

        return response()->noContent();
    }
}
