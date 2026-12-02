<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Jobs\SendAccountCode;
use App\Models\Role;
use App\Models\User;
use App\Support\TravelerAccess;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Timebox;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use OTPHP\TOTP;

class AccountController extends Controller
{
    public function register(Request $request)
    {
        $this->normalizeEmail($request);
        $input = $request->validate([
            'name' => 'required|string|max:120',
            'email' => ['required', 'email', 'max:254', Rule::unique('users')],
            'password' => ['required', 'string', 'min:12', 'confirmed', $this->passwordBytes(...)],
        ]);

        try {
            $user = DB::transaction(function () use ($input) {
                $user = User::create($input)->refresh();
                $role = Role::firstOrCreate(['code' => 'WISATAWAN'], ['name' => 'Wisatawan']);
                $user->roles()->attach($role, ['status' => 'APPROVED']);
                TravelerAccess::audit($user, 'ACCOUNT_REGISTERED');
                $this->sendCode($user, 'verify');

                return $user;
            });
        } catch (UniqueConstraintViolationException $e) {
            if (! User::where('email', $input['email'])->exists()) {
                throw $e;
            }
            throw ValidationException::withMessages(['email' => 'Email sudah terdaftar.']);
        }

        return $this->sessionResponse($this->newSession($request, $user, null), 201);
    }

    public function login(Request $request)
    {
        $this->normalizeEmail($request);
        $input = $request->validate(['email' => 'required|email|max:254', 'password' => ['required', 'string', $this->passwordBytes(...)]]);
        $user = User::where('email', $input['email'])->first();
        // Hash dummy memastikan akun yang tidak ada tetap melalui pemeriksaan sandi.
        $hash = $user?->password ?? '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
        abort_unless(Hash::check($input['password'], $hash) && $user?->is_active, 401);
        $role = $user->email_verified_at && TravelerAccess::grants($user)->where('roles.code', 'WISATAWAN')->exists() ? 'WISATAWAN' : null;
        TravelerAccess::audit($user, 'LOGIN');

        return $this->sessionResponse($this->newSession($request, $user, $role));
    }

    private function newSession(Request $request, User $user, ?string $role, ?Carbon $mfa = null): array
    {
        $expires = now()->addHours(8);
        if ($request->hasSession()) {
            Auth::guard('web')->login($user);
            $request->session()->regenerate();
            $request->session()->put('auth', ['version' => $user->session_version, 'expires' => $expires->timestamp, 'role' => $role, 'mfa' => $mfa?->timestamp]);

            return $this->profile($user, $role) + ['csrf_token' => $request->session()->token()];
        }

        $issued = $user->createToken('aplikasi', ['*'], $expires);
        $issued->accessToken->forceFill(['session_version' => $user->session_version, 'active_role' => $role, 'mfa_at' => $mfa])->save();

        return $this->profile($user, $role) + ['access_token' => $issued->plainTextToken, 'expires_at' => $expires->toISOString()];
    }

    public function renew(Request $request)
    {
        $input = $request->validate(['password' => ['required', 'string', $this->passwordBytes(...)]]);
        $user = $request->user();
        abort_unless(Hash::check($input['password'], $user->password), 403);

        return DB::transaction(function () use ($request, $user) {
            if ($token = TravelerAccess::token($request)) {
                abort_unless($user->tokens()->whereKey($token->id)->delete() === 1, 401);
            }
            TravelerAccess::audit($user, 'SESSION_RENEWED');

            return $this->sessionResponse($this->newSession($request, $user, TravelerAccess::role($request) === 'SUPER_ADMIN' ? null : TravelerAccess::role($request)));
        });
    }

    private function sessionResponse(array $data, int $status = 200)
    {
        return response()->json(['data' => $data], $status)->header('Cache-Control', 'no-store, private');
    }

    public function adminAccess()
    {
        return ['data' => ['active_role' => 'SUPER_ADMIN', 'mfa_verified' => true]];
    }

    public function logout(Request $request)
    {
        if ($token = TravelerAccess::token($request)) {
            $token->delete();
        } else {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }
        TravelerAccess::audit($request->user(), 'LOGOUT');

        return response()->noContent();
    }

    public function me(Request $request)
    {
        return ['data' => $this->profile($request->user(), TravelerAccess::role($request))];
    }

    private function profile(User $user, ?string $role): array
    {
        return [
            'id' => $user->id, 'name' => $user->name, 'email' => $user->email,
            'email_verified' => $user->email_verified_at !== null, 'active_role' => $role,
            'roles' => $user->email_verified_at ? TravelerAccess::grants($user)->select('roles.code', 'roles.name')->distinct()->orderBy('roles.code')->get() : [],
        ];
    }

    public function update(Request $request)
    {
        $request->user()->update($request->validate(['name' => 'required|string|max:120']));
        TravelerAccess::audit($request->user(), 'PROFILE_UPDATED');

        return $this->me($request);
    }

    public function roles(Request $request)
    {
        return ['data' => $this->profile($request->user(), TravelerAccess::role($request))['roles']];
    }

    public function selectRole(Request $request)
    {
        $input = $request->validate([
            'role' => ['required', Rule::in(TravelerAccess::ROLES)],
            'mfa_code' => 'nullable|regex:/^[0-9]{6}$/',
            'organization_id' => 'prohibited',
        ]);
        $user = $request->user();
        $role = $input['role'];
        abort_unless($user->email_verified_at && TravelerAccess::grants($user)->where('roles.code', $role)->exists(), 403);

        if ($role === 'SUPER_ADMIN') {
            abort_unless($user->mfa_secret && isset($input['mfa_code']), 403);
            $now = now()->timestamp;
            $totp = TOTP::createFromSecret($user->mfa_secret);
            $step = intdiv($now, 30);
            abort_unless($totp->verify($input['mfa_code'], $now), 403);

            return DB::transaction(function () use ($request, $user, $step, $role) {
                $accepted = User::whereKey($user->id)->where('mfa_secret', $user->getRawOriginal('mfa_secret'))
                    ->where(fn ($q) => $q->whereNull('mfa_last_step')->orWhere('mfa_last_step', '<', $step))
                    ->update(['mfa_last_step' => $step]);
                abort_unless($accepted === 1, 403);
                if ($token = TravelerAccess::token($request)) {
                    abort_unless($user->tokens()->whereKey($token->id)->delete() === 1, 401);
                }
                TravelerAccess::audit($user, 'ADMIN_MFA_ROLE_ACTIVATED');

                return $this->sessionResponse($this->newSession($request, $user, $role, now()));
            });
        }

        $this->setRole($request, $role);
        TravelerAccess::audit($user, 'ROLE_CHANGED');

        return ['data' => $this->profile($user, $role)];
    }

    private function setRole(Request $request, string $role, $mfa = null): void
    {
        if ($token = TravelerAccess::token($request)) {
            $token->forceFill(['active_role' => $role, 'mfa_at' => $mfa])->save();
        } else {
            $request->session()->put(['auth.role' => $role, 'auth.mfa' => $mfa?->timestamp]);
        }
    }

    public function resend(Request $request)
    {
        $user = $request->user();
        if (! $user->email_verified_at) {
            DB::transaction(function () use ($user) {
                $locked = User::lockForUpdate()->findOrFail($user->id);
                if (! $locked->email_verified_at) {
                    $this->sendCode($locked, 'verify');
                }
            });
        }

        return response()->noContent();
    }

    public function verify(Request $request)
    {
        $code = $request->validate(['code' => 'required|string|size:64'])['code'];
        $user = $request->user();
        DB::transaction(function () use ($user, $code) {
            $locked = User::lockForUpdate()->findOrFail($user->id);
            $record = DB::table('email_verification_tokens')->where('user_id', $user->id)->first();
            $this->validateCode($record, $code, 'expires_at');
            $locked->forceFill(['email_verified_at' => now()])->save();
            DB::table('email_verification_tokens')->where('user_id', $user->id)->delete();
            TravelerAccess::audit($locked, 'EMAIL_VERIFIED');
        });
        $user->refresh();
        $role = TravelerAccess::grants($user)->where('roles.code', 'WISATAWAN')->exists() ? 'WISATAWAN' : null;
        if ($role) {
            $this->setRole($request, $role);
        }

        return ['data' => $this->profile($user, $role)];
    }

    public function forgot(Request $request)
    {
        $this->normalizeEmail($request);
        $email = $request->validate(['email' => 'required|email|max:254'])['email'];
        (new Timebox)->call(function () use ($email) {
            DB::transaction(function () use ($email) {
                $user = User::where('email', $email)->where('is_active', true)->lockForUpdate()->first();
                if ($user) {
                    $this->sendCode($user, 'reset');
                }
            });
        }, 150_000);

        return ['data' => ['message' => 'Jika akun tersedia, petunjuk akan dikirim.']];
    }

    public function reset(Request $request)
    {
        $this->normalizeEmail($request);
        $input = $request->validate([
            'email' => 'required|email|max:254',
            'code' => 'required|string|size:64',
            'password' => ['required', 'string', 'min:12', 'confirmed', $this->passwordBytes(...)],
        ]);
        DB::transaction(function () use ($input) {
            $user = User::where('email', $input['email'])->where('is_active', true)->lockForUpdate()->first();
            $record = $user ? DB::table('password_reset_tokens')->where('email', $user->email)->first() : null;
            $this->validateCode($record, $input['code'], 'created_at');
            $user->forceFill(['password' => $input['password'], 'remember_token' => null])->save();
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            TravelerAccess::revoke($user);
            TravelerAccess::audit($user, 'PASSWORD_RESET');
        });

        return response()->noContent();
    }

    private function validateCode(?object $record, string $code, string $column): void
    {
        $deadline = isset($record->$column) ? Carbon::parse($record->$column) : null;
        if ($column === 'created_at') {
            $deadline?->addMinutes(30);
        }
        if (! $deadline?->isFuture() || ! hash_equals($record->token, hash('sha256', $code))) {
            throw ValidationException::withMessages(['code' => 'Kode tidak valid atau kedaluwarsa.']);
        }
    }

    private function sendCode(User $user, string $purpose): void
    {
        $code = bin2hex(random_bytes(32));
        $hash = hash('sha256', $code);
        if ($purpose === 'verify') {
            DB::table('email_verification_tokens')->updateOrInsert(['user_id' => $user->id], ['token' => $hash, 'expires_at' => now()->addMinutes(30)]);
        } else {
            DB::table('password_reset_tokens')->updateOrInsert(['email' => $user->email], ['token' => $hash, 'created_at' => now()]);
        }
        SendAccountCode::dispatch($user->email, $purpose, $code)->afterCommit();
    }

    private function passwordBytes(string $attribute, mixed $value, \Closure $fail): void
    {
        if (is_string($value) && strlen($value) > 72) {
            $fail('Sandi melebihi batas 72 byte.');
        }
    }

    private function normalizeEmail(Request $request): void
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower(trim($request->input('email')))]);
        }
    }
}
