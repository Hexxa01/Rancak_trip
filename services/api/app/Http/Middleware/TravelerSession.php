<?php

namespace App\Http\Middleware;

use App\Support\TravelerAccess;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TravelerSession
{
    public function handle(Request $request, Closure $next, ?string $required = null)
    {
        $guard = $request->hasSession() ? 'web' : 'sanctum';
        $user = Auth::guard($guard)->user();
        abort_unless($user, 401);
        $request->setUserResolver(fn () => $user);
        $token = TravelerAccess::token($request);
        abort_unless($token || $request->hasSession(), 401);
        $version = $token ? $token->session_version : $request->session()->get('auth.version');
        abort_unless($user->is_active && $version !== null && (int) $version === (int) $user->session_version, 401);
        $expires = $token ? $token->expires_at?->timestamp : $request->session()->get('auth.expires');
        abort_unless($expires > now()->timestamp, 401);

        $role = $token ? $token->active_role : $request->session()->get('auth.role');
        $mfa = $token ? $token->mfa_at?->timestamp : $request->session()->get('auth.mfa');
        if (! $user->email_verified_at || ! $role || ! TravelerAccess::grants($user)->where('roles.code', $role)->exists()
            || ($role === 'SUPER_ADMIN' && (! $user->mfa_secret || ! $mfa || $mfa <= now()->subMinutes(15)->timestamp))) {
            if ($role) {
                if ($token) {
                    $token->newQuery()->whereKey($token->id)->where('active_role', $role)->update(['active_role' => null, 'mfa_at' => null]);
                } else {
                    $request->session()->forget(['auth.role', 'auth.mfa']);
                }
            }
            $role = null;
        }

        $request->attributes->set('active_role', $role);
        if ($required !== null && $role !== $required) {
            if ($required === 'SUPER_ADMIN') {
                TravelerAccess::audit($user, 'akses_admin_ditolak');
            }
            abort(403);
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
