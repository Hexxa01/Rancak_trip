<?php

namespace App\Providers;

use App\Models\AccessToken;
use App\Models\User;
use App\Support\TravelerAccess;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Sanctum::usePersonalAccessTokenModel(AccessToken::class);
        RateLimiter::for('account', function (Request $request) {
            $email = $request->input('email');

            $target = is_string($email) ? strtolower(trim($email)) : (string) ($request->user()?->id ?? $request->ip());

            return [
                Limit::perMinute(18)->by('target:'.hash('sha256', $target)),
                Limit::perMinute(25)->by('ip:'.$request->ip()),
                Limit::perMinute(6)->by('actor:'.hash('sha256', $request->ip().'|'.(is_string($email) ? strtolower(trim($email)) : ''))),
            ];
        });
        User::updating(function (User $user) {
            if ($user->isDirty('is_active')) {
                $user->session_version++;
            }
        });
        User::updated(function (User $user) {
            if ($user->wasChanged('is_active')) {
                $user->tokens()->delete();
                DB::table('sessions')->where('user_id', $user->id)->delete();
                TravelerAccess::audit($user, 'ACCOUNT_STATUS_CHANGED');
            }
        });
    }
}
