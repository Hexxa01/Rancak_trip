<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\BusinessEntry;
use App\Models\Organization;
use App\Models\User;
use App\Support\PartnerEvents;
use App\Support\TravelerAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrganizationController
{
    private function profile(Request $r): array
    {
        return $r->validate(['name' => 'required|string|max:180', 'description' => 'required|string|max:4000', 'region_id' => 'required|integer|exists:regions,id', 'address' => 'required|string|max:500', 'contact_name' => 'required|string|max:150', 'contact' => 'required|string|regex:/^\+?[0-9 ()-]{6,24}$/', 'organization_id' => 'prohibited', 'role' => 'prohibited', 'verification_status' => 'prohibited']);
    }

    public function onboard(Request $r)
    {
        $data = $this->profile($r);

        $type = $r->is('*/umkm/onboarding') ? 'UMKM' : 'POKDARWIS';
        if ($type === 'UMKM') {
            $r->validate(['category' => 'required|in:kuliner,oleh-oleh,kerajinan,lainnya']);
        }

        return DB::transaction(function () use ($r, $data, $type) {
            $user = User::lockForUpdate()->findOrFail($r->user()->id);
            abort_unless($user->is_active && $user->email_verified_at, 403);
            $role = DB::table('roles')->where('code', $type)->value('id');
            $existing = Organization::where('founder_id', $user->id)->where('type', $type)->lockForUpdate()->first();
            if ($existing) {
                abort_unless(TravelerAccess::organization($user, $type, $existing->id), 403);

                return ['data' => $existing];
            }
            abort_if(DB::table('user_roles')->where(['user_id' => $user->id, 'role_id' => $role])->exists() || $user->organizations()->where('type', $type)->exists(), 409, 'Keanggotaan sebelumnya perlu diperiksa.');
            $org = Organization::create($data + ['code' => (string) Str::uuid(), 'type' => $type, 'verification_status' => 'ACTIVE', 'founder_id' => $user->id]);
            $user->organizations()->attach($org, ['membership_role' => 'OWNER']);
            $user->roles()->attach($role, ['organization_id' => $org->id, 'status' => 'ACTIVE']);
            if ($type === 'UMKM') {
                BusinessEntry::create(['organization_id' => $org->id, 'kind' => 'profile', 'draft' => [
                    'name' => $org->name, 'category' => $r->input('category'), 'description' => $org->description,
                    'address' => $org->address, 'region_id' => $org->region_id, 'telephone' => preg_replace('/[^0-9+]/', '', $org->contact),
                ]]);
            }
            foreach (['organisasi_dibuat', 'keanggotaan_dibuat', 'pendaftaran_mitra', 'peran_diaktifkan'] as $action) {
                PartnerEvents::record($r, $org->id, $action, notify: $action === 'peran_diaktifkan');
            }

            return response()->json(['data' => $org], 201);
        });
    }

    public function index(Request $r)
    {
        return ['data' => Organization::whereIn('id', TravelerAccess::grants($r->user())->where('roles.code', 'POKDARWIS')->select('grant.organization_id'))->orderBy('id')->get()];
    }

    public function update(Request $r, int $organization)
    {
        $data = $this->profile($r);

        return DB::transaction(function () use ($r, $organization, $data) {
            $org = self::authorized($r, $organization);
            abort_if($org->region_id != $data['region_id'] && DB::table('user_roles')->where('organization_id', $organization)->whereNotNull('region_id')->exists(), 409, 'Perubahan wilayah bertentangan dengan penugasan yang berlaku.');
            $org->update($data);
            PartnerEvents::record($r, $organization, 'profil_diubah');

            return ['data' => $org];
        });
    }

    public static function authorized(Request $r, int $organization, string $type = 'POKDARWIS'): Organization
    {
        $org = Organization::lockForUpdate()->findOrFail($organization);
        abort_unless(TravelerAccess::role($r) === $type && TravelerAccess::organization($r->user(), $type, $organization), 404);

        return $org;
    }
}
