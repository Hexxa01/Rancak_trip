<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\User;
use App\Support\EcosystemEvents;
use App\Support\TravelerAccess;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdministrationController
{
    private const USER_FIELDS = ['id', 'name', 'email', 'is_active', 'created_at', 'email_verified_at'];

    public function users(Request $r)
    {
        $v = $r->validate(['q' => 'nullable|string|max:120', 'role' => ['sometimes', Rule::in(TravelerAccess::ROLES)], 'active' => 'sometimes|boolean']);
        $q = User::select(self::USER_FIELDS);
        if (! empty($v['q'])) {
            $q->where('name', 'ilike', '%'.addcslashes($v['q'], '%_\\').'%');
        }
        if (isset($v['active'])) {
            $q->where('is_active', $r->boolean('active'));
        }
        if (isset($v['role'])) {
            $q->whereHas('roles', fn ($row) => $row->where('code', $v['role']));
        }

        return $q->orderByDesc('id')->paginate(30);
    }

    public function user(int $id)
    {
        $u = User::select(self::USER_FIELDS)->findOrFail($id);

        return ['data' => $u, 'grants' => DB::table('user_roles as g')->join('roles as r', 'r.id', '=', 'g.role_id')->where('g.user_id', $id)->get(['g.id', 'r.code', 'g.status', 'g.organization_id']), 'memberships' => DB::table('organization_members')->where('user_id', $id)->get(['organization_id', 'active', 'membership_role'])];
    }

    public function changeUser(Request $r, int $id, string $action)
    {
        $v = $r->validate(['reason' => 'required|string|max:500', 'grant_id' => str_starts_with($action, 'role-') ? 'required|integer' : 'prohibited']);

        return DB::transaction(function () use ($r, $id, $action, $v) {
            $user = User::lockForUpdate()->findOrFail($id);
            abort_if($user->id === $r->user()->id || $user->roles()->where('code', 'SUPER_ADMIN')->exists(), 403);
            if (str_starts_with($action, 'role-')) {
                $g = DB::table('user_roles')->where(['user_id' => $id, 'id' => $v['grant_id']]);
                $grant = $g->lockForUpdate()->first();
                abort_unless($grant, 404);
                if ($action === 'role-suspend') {
                    abort_unless(in_array($grant->status, ['APPROVED', 'ACTIVE'], true), 409);
                    $g->update(['previous_active_status' => $grant->status, 'status' => 'SUSPENDED']);
                } else {
                    abort_unless($grant->status === 'SUSPENDED' && in_array($grant->previous_active_status, ['APPROVED', 'ACTIVE'], true), 409);
                    $g->update(['status' => $grant->previous_active_status, 'previous_active_status' => null]);
                }
            } elseif ($action !== 'revoke') {
                $active = $action === 'restore';
                abort_if($user->is_active === $active, 409);
                $user->forceFill(['is_active' => $active])->save();
            }
            TravelerAccess::revoke($user);
            EcosystemEvents::record($r, 'akun_'.$action, 'user', $id, $v, [$id]);

            return response()->noContent();
        });
    }

    public function masters(string $type)
    {
        $q = DB::table($type)->orderBy('position')->orderBy('name');
        $table = $type === 'categories' ? 'destinations' : 'destination_facilities';
        $col = $type === 'categories' ? 'category_id' : 'facility_id';

        return $q->select("$type.*")->selectSub(DB::table($table)->selectRaw('count(*)')->whereColumn($col, "$type.id"), 'usage_count')->paginate(50);
    }

    public function master(Request $r, string $type, ?int $id = null)
    {
        $v = $r->validate(['name' => 'required|string|max:100', 'position' => 'required|integer|between:0,10000', 'active' => 'required|boolean', 'reason' => 'required|string|max:500']);

        return DB::transaction(function () use ($r, $type, $id, $v) {
            $values = ['name' => $v['name'], 'position' => $v['position'], 'active' => $v['active'], 'updated_at' => now()];
            if ($id) {
                abort_unless(DB::table($type)->where('id', $id)->lockForUpdate()->first(), 404);
                DB::table($type)->where('id', $id)->update($values);
            } else {
                $id = DB::table($type)->insertGetId($values + ['slug' => Str::slug($v['name']).'-'.Str::uuid(), 'created_at' => now()]);
            }
            EcosystemEvents::record($r, 'master_diubah', $type, $id, ['reason' => $v['reason']]);

            return ['data' => DB::table($type)->find($id)];
        });
    }

    public function settings()
    {
        return ['data' => DB::table('platform_settings')->orderBy('key')->get(['key', 'value'])];
    }

    public function setting(Request $r)
    {
        $v = $r->validate(['support_email' => 'required|email|max:180', 'reason' => 'required|string|max:500']);

        return DB::transaction(function () use ($r, $v) {
            DB::table('platform_settings')->upsert([['key' => 'support_email', 'value' => $v['support_email'], 'created_at' => now(), 'updated_at' => now()]], ['key'], ['value', 'updated_at']);
            EcosystemEvents::record($r, 'kontak_bantuan_diubah', 'setting', 'support_email', ['reason' => $v['reason']]);

            return $this->settings();
        });
    }

    public function audit(Request $r)
    {
        $v = $r->validate(['actor_id' => 'sometimes|integer', 'action' => 'sometimes|string|max:100', 'resource_type' => 'sometimes|string|max:80', 'outcome' => 'sometimes|string|max:20', 'from' => 'sometimes|date_format:Y-m-d', 'until' => 'sometimes|date_format:Y-m-d']);
        $events = DB::table('partner_events')->select('id', 'actor_id', 'active_role', 'organization_id', 'destination_id', 'action', 'details', 'correlation_id', 'created_at');
        $security = DB::table('security_audits')->selectRaw("id,user_id as actor_id,NULL::varchar as active_role,NULL::bigint as organization_id,NULL::bigint as destination_id,event as action,jsonb_build_object('resource_type','account','resource_id',user_id,'outcome',CASE WHEN event='akses_admin_ditolak' THEN 'denied' ELSE 'recorded' END) as details,NULL::uuid as correlation_id,created_at");
        $q = DB::query()->fromSub($events->unionAll($security), 'audit_events');
        foreach (['actor_id', 'action', 'resource_type', 'outcome'] as $k) {
            if (isset($v[$k])) {
                $q->where(in_array($k, ['resource_type', 'outcome']) ? 'details->'.$k : $k, $v[$k]);
            }
        }
        if (isset($v['from'])) {
            $q->where('created_at', '>=', $v['from'].'T00:00:00+07:00');
        }
        if (isset($v['until'])) {
            $q->where('created_at', '<', CarbonImmutable::parse($v['until'], 'Asia/Jakarta')->addDay());
        }

        return $q->orderByDesc('created_at')->orderByDesc('id')->paginate(30);
    }
}
