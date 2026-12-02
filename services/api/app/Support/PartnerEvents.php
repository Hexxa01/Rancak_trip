<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PartnerEvents
{
    public static function record(Request $request, int $organization, string $action, ?int $destination = null, array $details = [], bool $notify = false): void
    {
        $id = DB::table('partner_events')->insertGetId(['actor_id' => $request->user()->id, 'active_role' => TravelerAccess::role($request) ?? 'TANPA_PERAN', 'organization_id' => $organization, 'destination_id' => $destination, 'action' => $action, 'details' => json_encode($details + ['outcome' => 'success'], JSON_THROW_ON_ERROR)]);
        if ($notify) {
            foreach (DB::table('organization_members')->where(['organization_id' => $organization, 'active' => true])->pluck('user_id') as $user) {
                DB::table('partner_notifications')->insert(['user_id' => $user, 'event_id' => $id]);
            }
        }
    }
}
