<?php

namespace Tests\Feature;

use App\Jobs\SendAccountCode;
use App\Models\Destination;
use App\Models\Organization;
use App\Models\Role;
use App\Models\User;
use App\Support\TravelerAccess;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use OTPHP\TOTP;
use Tests\TestCase;

class TravelerPhaseTest extends TestCase
{
    use RefreshDatabase;

    private const API = '/api/v1';

    private const PASSWORD = 'Sandi untuk pengujian saja';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Queue::fake();
    }

    private function user(): User
    {
        $user = User::factory()->create(['password' => self::PASSWORD])->refresh();
        $user->roles()->attach(Role::where('code', 'WISATAWAN')->firstOrFail(), ['status' => 'APPROVED']);

        return $user;
    }

    private function login(User $user): string
    {
        return $this->callApi('POST', '/auth/login', ['email' => $user->email, 'password' => self::PASSWORD])
            ->assertOk()->json('data.access_token');
    }

    private function callApi(string $method, string $path, array $body = [], ?string $token = null)
    {
        app('auth')->forgetGuards();

        return $this->json($method, self::API.$path, $body, $token ? ['Authorization' => 'Bearer '.$token] : []);
    }

    private function published(): Destination
    {
        return Destination::published()->where('operation_status', 'OPEN')->firstOrFail();
    }

    public function test_registration_grants_only_traveler_and_verification_unlocks_private_routes(): void
    {
        $data = ['name' => 'Wisatawan Uji', 'email' => 'Traveler@example.test', 'password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD, 'role' => 'SUPER_ADMIN'];
        $this->callApi('POST', '/auth/register', array_replace($data, ['password' => 'pendek']))->assertUnprocessable();
        $token = $this->callApi('POST', '/auth/register', $data)
            ->assertCreated()->assertJsonPath('data.email_verified', false)->json('data.access_token');
        $this->callApi('POST', '/auth/register', $data)->assertUnprocessable()->assertJsonValidationErrors('email');
        $user = User::where('email', 'traveler@example.test')->firstOrFail();
        $this->assertTrue(Hash::check(self::PASSWORD, $user->password));
        $this->assertSame(['WISATAWAN'], $user->roles()->pluck('code')->all());
        $this->assertDatabaseHas('email_verification_tokens', ['user_id' => $user->id]);
        Queue::assertPushed(SendAccountCode::class);

        $this->callApi('GET', '/me/favorites', token: $token)->assertForbidden();
        $code = bin2hex(random_bytes(32));
        DB::table('email_verification_tokens')->where('user_id', $user->id)->update(['token' => hash('sha256', $code)]);
        $this->callApi('POST', '/auth/verify-email', ['code' => $code], $token)->assertOk()->assertJsonPath('data.active_role', 'WISATAWAN');
        $this->callApi('POST', '/auth/verify-email', ['code' => $code], $token)->assertUnprocessable();
        $this->callApi('PATCH', '/auth/me', ['name' => 'Nama Baru', 'is_active' => false], $token)->assertOk()->assertJsonPath('data.name', 'Nama Baru');
        $this->assertTrue($user->fresh()->is_active);
        $this->callApi('GET', '/me/favorites', token: $token)->assertOk();
    }

    public function test_credentials_renewal_logout_expiry_rate_limit_and_suspension(): void
    {
        $user = $this->user();
        $this->callApi('POST', '/auth/login', ['email' => $user->email, 'password' => 'keliru'])->assertUnauthorized();
        $token = $this->login($user);
        $this->callApi('POST', '/auth/renew', ['password' => 'keliru'], $token)->assertForbidden();
        $renewed = $this->callApi('POST', '/auth/renew', ['password' => self::PASSWORD], $token)->assertOk()->json('data.access_token');
        $this->callApi('GET', '/auth/me', token: $token)->assertUnauthorized();
        $this->callApi('POST', '/auth/logout', token: $renewed)->assertNoContent();
        $this->callApi('GET', '/auth/me', token: $renewed)->assertUnauthorized();

        $token = $this->login($user);
        $user->tokens()->update(['expires_at' => now()->subSecond()]);
        $this->callApi('GET', '/auth/me', token: $token)->assertUnauthorized();

        $token = $this->login($user);
        $user->forceFill(['is_active' => false])->save();
        $this->callApi('GET', '/auth/me', token: $token)->assertUnauthorized();
        $user->forceFill(['is_active' => true])->save();
        $this->callApi('GET', '/auth/me', token: $token)->assertUnauthorized();
        foreach (range(1, 6) as $attempt) {
            $this->callApi('POST', '/auth/login', ['email' => 'rate@example.test', 'password' => 'keliru'])->assertUnauthorized();
        }
        $this->callApi('POST', '/auth/login', ['email' => 'rate@example.test', 'password' => 'keliru'])->assertTooManyRequests();
    }

    public function test_password_reset_is_generic_expiring_single_use_and_revokes_sessions(): void
    {
        $user = $this->user();
        $token = $this->login($user);
        $existing = $this->callApi('POST', '/auth/forgot-password', ['email' => $user->email])->assertOk();
        $this->callApi('POST', '/auth/forgot-password', ['email' => 'inexistent@example.test'])->assertExactJson($existing->json());
        $code = bin2hex(random_bytes(32));
        DB::table('password_reset_tokens')->where('email', $user->email)->update(['token' => hash('sha256', $code), 'created_at' => now()->subHour()]);
        $data = ['email' => $user->email, 'code' => $code, 'password' => 'Sandi tersetel ulang 2026', 'password_confirmation' => 'Sandi tersetel ulang 2026'];
        $this->callApi('POST', '/auth/reset-password', $data)->assertUnprocessable();
        DB::table('password_reset_tokens')->where('email', $user->email)->update(['created_at' => now()]);
        $this->callApi('POST', '/auth/reset-password', $data)->assertNoContent();
        $this->callApi('POST', '/auth/reset-password', $data)->assertUnprocessable();
        $this->callApi('GET', '/auth/me', token: $token)->assertUnauthorized();
        $this->assertTrue(Hash::check($data['password'], $user->fresh()->password));
    }

    public function test_grants_are_scoped_and_super_admin_requires_a_fresh_single_use_totp(): void
    {
        $user = $this->user();
        $token = $this->login($user);
        $this->callApi('GET', '/auth/admin-access', token: $token)->assertForbidden();
        $this->callApi('POST', '/auth/select-role', ['role' => 'SUPER_ADMIN'], $token)->assertForbidden();
        $partner = Role::where('code', 'POKDARWIS')->firstOrFail();
        $organization = Organization::where('type', 'POKDARWIS')->firstOrFail();
        $other = Organization::whereKeyNot($organization->id)->firstOrFail();
        $user->roles()->attach($partner, ['status' => 'PENDING', 'organization_id' => $organization->id]);
        $user->organizations()->attach($organization, ['membership_role' => 'MEMBER']);
        $this->callApi('POST', '/auth/select-role', ['role' => 'POKDARWIS'], $token)->assertForbidden();
        $user->roles()->updateExistingPivot($partner, ['status' => 'APPROVED']);
        $this->assertTrue(TravelerAccess::organization($user, 'POKDARWIS', $organization->id));
        $this->assertFalse(TravelerAccess::organization($user, 'POKDARWIS', $other->id));
        $this->callApi('POST', '/auth/select-role', ['role' => 'POKDARWIS', 'organization_id' => $other->id], $token)->assertUnprocessable();
        $this->callApi('POST', '/auth/select-role', ['role' => 'POKDARWIS'], $token)->assertOk();
        $this->callApi('GET', '/me/itineraries', token: $token)->assertForbidden();
        $organization->update(['verification_status' => 'SUSPENDED']);
        $this->callApi('GET', '/auth/me', token: $token)->assertJsonPath('data.active_role', null);
        $this->callApi('POST', '/auth/select-role', ['role' => 'POKDARWIS'], $token)->assertForbidden();
        $organization->update(['verification_status' => 'APPROVED']);
        $user->roles()->updateExistingPivot($partner, ['status' => 'SUSPENDED']);
        $this->callApi('POST', '/auth/select-role', ['role' => 'POKDARWIS'], $token)->assertForbidden();

        $this->travel(61)->seconds();
        $user->roles()->attach(Role::where('code', 'SUPER_ADMIN')->firstOrFail(), ['status' => 'APPROVED']);
        $this->callApi('POST', '/auth/select-role', ['role' => 'SUPER_ADMIN'], $token)->assertForbidden();
        $totp = TOTP::generate();
        $user->forceFill(['mfa_secret' => $totp->getSecret()])->save();
        $this->freezeTime();
        $data = ['role' => 'SUPER_ADMIN', 'mfa_code' => $totp->at(now()->timestamp)];
        $old = $token;
        $token = $this->callApi('POST', '/auth/select-role', $data, $old)->assertOk()
            ->assertJsonPath('data.active_role', 'SUPER_ADMIN')->json('data.access_token');
        $this->callApi('GET', '/auth/admin-access', token: $old)->assertUnauthorized();
        $this->callApi('GET', '/auth/admin-access', token: $token)->assertOk()->assertJsonPath('data.mfa_verified', true);
        $this->callApi('POST', '/auth/select-role', $data, $token)->assertForbidden();
        $this->travel(16)->minutes();
        $this->callApi('GET', '/auth/me', token: $token)->assertJsonPath('data.active_role', null);
    }

    public function test_favorites_use_owner_scope_and_only_add_published_destinations(): void
    {
        $a = $this->login($this->user());
        $b = $this->login($this->user());
        $dest = $this->published();
        $route = '/me/favorites/'.$dest->id;
        $this->callApi('PUT', $route)->assertUnauthorized();
        $this->callApi('PUT', $route, token: $a)->assertOk();
        $this->callApi('PUT', $route, token: $a)->assertOk();
        $this->assertDatabaseCount('favorites', 1);
        $this->callApi('GET', '/me/favorites', token: $a)->assertJsonCount(1, 'data');
        $this->callApi('GET', '/me/favorites', token: $b)->assertJsonCount(0, 'data');
        $this->callApi('GET', $route, token: $b)->assertJsonPath('data.favorite', false);
        $this->callApi('DELETE', $route, token: $b)->assertNoContent();
        $this->callApi('GET', $route, token: $a)->assertJsonPath('data.favorite', true);
        $dest->update(['publication_status' => 'ARCHIVED']);
        $this->callApi('PUT', $route, token: $b)->assertNotFound();
        $this->callApi('GET', '/me/favorites', token: $a)->assertJsonCount(0, 'data');
        $this->callApi('DELETE', $route, token: $a)->assertNoContent();
        $this->assertDatabaseCount('favorites', 0);
    }

    public function test_itinerary_conflicts_costs_order_archived_snapshots_and_owner_scope(): void
    {
        $a = $this->login($this->user());
        $b = $this->login($this->user());
        $first = $this->published();
        $first->update(['indicative_price_idr' => 15000]);
        $second = Destination::published()->whereKeyNot($first->id)->firstOrFail();
        $this->callApi('PUT', '/me/favorites/'.$first->id, token: $a)->assertOk();
        $plan = [
            'name' => 'Rencana dua hari', 'start_date' => '2026-12-10', 'end_date' => '2026-12-11',
            'days' => [['date' => '2026-12-10', 'stops' => [
                ['destination_id' => $first->id, 'visit_time' => '09:00', 'duration_minutes' => 90],
                ['destination_id' => $second->id, 'visit_time' => '10:00', 'duration_minutes' => 30],
            ]]],
        ];
        $this->callApi('POST', '/me/itineraries', array_replace($plan, ['end_date' => '2026-12-09']), $a)->assertUnprocessable();
        $bad = $plan;
        $bad['days'][0]['stops'][0]['duration_minutes'] = 0;
        $this->callApi('POST', '/me/itineraries', $bad, $a)->assertUnprocessable();
        $result = $this->callApi('POST', '/me/itineraries', $plan, $a)
            ->assertCreated()->assertJsonCount(2, 'data.days')->assertJsonFragment(['message' => 'Ada waktu kunjungan yang tumpang tindih.'])
            ->assertJsonPath('data.known_cost_idr', 15000)->assertJsonPath('data.unknown_price_count', 1)->json('data');
        $path = '/me/itineraries/'.$result['id'];
        $this->callApi('GET', $path, token: $b)->assertNotFound();
        $this->callApi('PATCH', $path, $plan, $b)->assertNotFound();
        $this->callApi('DELETE', $path, token: $b)->assertNotFound();
        $this->callApi('GET', '/me/itineraries', token: $b)->assertJsonCount(0, 'data');

        $first->update(['publication_status' => 'ARCHIVED']);
        $this->callApi('GET', $path, token: $a)->assertJsonPath('data.days.0.stops.0.available', false)
            ->assertJsonPath('data.days.0.stops.0.destination_id', null);
        $changed = array_replace($plan, ['name' => 'Rencana revisi', 'version' => 1, 'days' => [
            ['date' => '2026-12-10', 'stops' => [['id' => $result['days'][0]['stops'][1]['id']], ['id' => $result['days'][0]['stops'][0]['id']]]],
            ['date' => '2026-12-11', 'stops' => []],
        ]]);
        $this->callApi('PATCH', $path, $changed, $a)->assertOk()->assertJsonPath('data.version', 2)
            ->assertJsonPath('data.days.0.stops.0.destination_id', $second->id);
        $this->callApi('PATCH', $path, $changed, $a)->assertConflict();
        $changed['version'] = 2;
        array_pop($changed['days'][0]['stops']);
        $this->callApi('PATCH', $path, $changed, $a)->assertOk()->assertJsonCount(1, 'data.days.0.stops');
        $this->callApi('GET', $path, token: $this->login(User::findOrFail(DB::table('itineraries')->where('id', $result['id'])->value('user_id'))))
            ->assertJsonPath('data.name', 'Rencana revisi');
        $this->callApi('DELETE', $path, token: $a)->assertNoContent();
        $this->callApi('GET', $path, token: $a)->assertNotFound();
    }

    public function test_recommendations_exclude_closed_unpublished_and_unknown_price_when_budget_applied(): void
    {
        $dest = $this->published();
        $url = '/destinations/recommendations';
        $this->callApi('GET', $url)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $dest->id);
        $this->callApi('GET', $url.'?budget=15000')->assertOk()->assertJsonCount(0, 'data');
        $dest->update(['indicative_price_idr' => 15000]);
        $this->callApi('GET', $url.'?budget=15000&min_price=15000&facility=toilet')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.indicative_price_idr', 15000);
        $this->callApi('GET', $url.'?min_price=20000&max_price=10000')->assertUnprocessable();
    }

    public function test_web_uses_same_rules_without_returning_a_bearer_token(): void
    {
        $user = $this->user();
        $this->get('/wisata')->assertOk()->assertSee('csrf-token', false)->assertHeader('Cache-Control', 'no-store, private');
        $this->getJson('/wisata/api/me/itineraries')->assertUnauthorized();
        $this->postJson('/wisata/api/auth/login', ['email' => $user->email, 'password' => self::PASSWORD])
            ->assertOk()->assertJsonMissingPath('data.access_token')->assertJsonPath('data.active_role', 'WISATAWAN');
        $this->getJson('/wisata/api/me/favorites')->assertOk();
        $this->postJson('/wisata/api/auth/logout')->assertNoContent();
        $this->getJson('/wisata/api/me/favorites')->assertUnauthorized();
    }
}
