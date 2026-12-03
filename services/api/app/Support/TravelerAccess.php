<?php

namespace App\Support;

use App\Models\AccessToken;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TravelerAccess
{
    public const ROLES = ['WISATAWAN', 'POKDARWIS', 'UMKM', 'SUPER_ADMIN'];

    public static function grants(User $user): Builder
    {
        return DB::table('user_roles as grant')
            ->join('roles', 'roles.id', '=', 'grant.role_id')
            ->where('grant.user_id', $user->id)->where(fn (Builder $q) => $q->where('grant.status', 'APPROVED')->orWhere(fn (Builder $partner) => $partner->whereIn('roles.code', ['POKDARWIS', 'UMKM'])->where('grant.status', 'ACTIVE')))
            ->whereIn('roles.code', self::ROLES)
            ->where(function (Builder $query) {
                $query->where(function (Builder $unscoped) {
                    $unscoped->whereIn('roles.code', ['WISATAWAN', 'SUPER_ADMIN'])
                        ->whereNull('grant.organization_id')->whereNull('grant.region_id');
                })->orWhere(function (Builder $partner) {
                    $partner->whereIn('roles.code', ['POKDARWIS', 'UMKM'])
                        ->whereExists(function (Builder $membership) {
                            $membership->selectRaw('1')->from('organization_members as member')
                                ->join('organizations as organization', 'organization.id', '=', 'member.organization_id')
                                ->whereColumn('member.user_id', 'grant.user_id')
                                ->whereColumn('organization.id', 'grant.organization_id')
                                ->whereColumn('organization.type', 'roles.code')
                                ->where('member.active', true)->whereIn('organization.verification_status', ['APPROVED', 'ACTIVE'])
                                ->where(fn (Builder $scope) => $scope->whereNull('grant.region_id')->orWhereColumn('grant.region_id', 'organization.region_id'));
                        });
                });
            });
    }

    public static function role(Request $request): ?string
    {
        return $request->attributes->get('active_role');
    }

    public static function organization(User $user, string $role, int $organization): bool
    {
        return $user->is_active && $user->email_verified_at !== null
            && in_array($role, ['POKDARWIS', 'UMKM'], true)
            && self::grants($user)->where('roles.code', $role)->where('grant.organization_id', $organization)->exists();
    }

    public static function audit(User $user, string $event): void
    {
        DB::table('security_audits')->insert(['user_id' => $user->id, 'event' => $event]);
    }

    public static function revoke(User $user): void
    {
        $user->increment('session_version');
        $user->tokens()->delete();
        DB::table('sessions')->where('user_id', $user->id)->delete();
    }

    public static function token(Request $request): ?AccessToken
    {
        $token = $request->user()?->currentAccessToken();

        return $token instanceof AccessToken ? $token : null;
    }
}
