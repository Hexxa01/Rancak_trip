<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EcosystemEvents
{
    public static function record(Request $r, string $action, string $type, int|string $id, array $details = [], array $recipients = [], ?string $role = null): void
    {
        $correlation = $r->attributes->get('audit_correlation') ?? (string) Str::uuid();
        $r->attributes->set('audit_correlation', $correlation);
        $event = DB::table('partner_events')->insertGetId(['correlation_id' => $correlation, 'actor_id' => $r->user()->id, 'active_role' => TravelerAccess::role($r) ?? 'AKUN', 'action' => $action, 'details' => json_encode(['resource_type' => $type, 'resource_id' => $id, 'outcome' => 'success'] + $details, JSON_THROW_ON_ERROR)]);
        foreach (array_unique($recipients) as $user) {
            DB::table('partner_notifications')->insert(['event_id' => $event, 'user_id' => $user, 'target_role' => $role]);
        }
    }

    public static function admins(): array
    {
        return DB::table('user_roles as g')->join('roles as r', 'g.role_id', '=', 'r.id')->join('users as u', 'u.id', '=', 'g.user_id')->where('r.code', 'SUPER_ADMIN')->where('g.status', 'APPROVED')->whereNull('g.organization_id')->whereNull('g.region_id')->whereNotNull('u.mfa_secret')->whereNotNull('u.email_verified_at')->where('u.is_active', true)->pluck('u.id')->all();
    }
}
