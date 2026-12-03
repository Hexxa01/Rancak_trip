<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use OTPHP\TOTP;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class PartnerPublishingTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function account(): array
    {
        $u = User::factory()->create(['password' => 'Sandi untuk pengujian saja']);
        $u->roles()->attach(Role::where('code', 'WISATAWAN')->firstOrFail(), ['status' => 'APPROVED']);

        return [$u, $this->api('POST', 'auth/login', ['email' => $u->email, 'password' => 'Sandi untuk pengujian saja'])->assertOk()->json('data.access_token')];
    }

    private function api($method, $path, $data = [], $token = null)
    {
        app('auth')->forgetGuards();

        return $this->json($method, '/api/v1/'.$path, $data, $token ? ['Authorization' => 'Bearer '.$token] : []);
    }

    private function profile(): array
    {
        return ['name' => 'Kelompok uji', 'description' => 'Kelompok wisata', 'region_id' => DB::table('regions')->min('id'), 'address' => 'Alamat uji', 'contact_name' => 'Pengelola', 'contact' => '+628110000000'];
    }

    private function partner($token): int
    {
        $org = $this->api('POST', 'partner/onboarding', $this->profile(), $token)->assertCreated()->json('data.id');
        $this->api('POST', 'partner/onboarding', $this->profile(), $token)->assertOk()->assertJsonPath('data.id', $org);
        $this->api('POST', 'auth/select-role', ['role' => 'POKDARWIS'], $token)->assertOk();

        return $org;
    }

    public function test_incomplete_transaction_and_unverified_identity_cannot_gain_a_role(): void
    {
        [$user,$token] = $this->account();
        $user->forceFill(['email_verified_at' => null])->save();
        $this->api('POST', 'partner/onboarding', $this->profile(), $token)->assertForbidden();
        $user->forceFill(['email_verified_at' => now()])->save();
        $this->api('POST', 'auth/select-role', ['role' => 'WISATAWAN'], $token)->assertOk();
        DB::statement("ALTER TABLE partner_events ADD CONSTRAINT uji_gagal_aktivasi CHECK(action <> 'peran_diaktifkan')");
        $this->api('POST', 'partner/onboarding', $this->profile(), $token)->assertStatus(500);
        $this->assertDatabaseMissing('organizations', ['founder_id' => $user->id]);
        $this->assertDatabaseMissing('organization_members', ['user_id' => $user->id]);
        $this->assertFalse($user->roles()->where('code', 'POKDARWIS')->exists());
        $this->assertDatabaseCount('partner_events', 0);
    }

    public function test_region_manipulation_does_not_grant_organization_access(): void
    {
        [, $a] = $this->account();
        $org = $this->partner($a);
        [, $b] = $this->account();
        $other = $this->profile();
        $other['region_id'] = DB::table('regions')->max('id');
        $this->api('POST', 'partner/onboarding', $other, $b)->assertCreated();
        $this->api('POST', 'auth/select-role', ['role' => 'POKDARWIS'], $b)->assertOk();
        $this->api('GET', "partner/organizations/$org/destinations?region_id=".$other['region_id'], [], $b)->assertNotFound();
        $this->api('POST', "partner/organizations/$org/destinations", ['content' => ['name' => 'Draf', 'region_id' => $other['region_id']]], $b)->assertNotFound();
        $this->assertDatabaseHas('partner_events', ['action' => 'akses_kelola_ditolak', 'organization_id' => $org]);
    }

    public function test_onboarding_checks_identity_suspension_scope_and_notification_ownership(): void
    {
        [$u,$t] = $this->account();
        $this->api('POST', 'partner/onboarding', [], $t)->assertUnprocessable();
        $this->api('POST', 'partner/onboarding', $this->profile() + ['role' => 'SUPER_ADMIN'], $t)->assertUnprocessable();
        $this->api('POST', 'partner/onboarding', $this->profile())->assertUnauthorized();
        $org = $this->partner($t);
        $this->api('GET', 'partner/organizations', [], $t)->assertJsonPath('data.0.id', $org);
        $n = $this->api('GET', 'notifications', [], $t)->assertJsonPath('unread', 1)->json('data.data.0.id');
        [, $other] = $this->account();
        $this->api('PUT', "notifications/$n/read", [], $other)->assertNotFound();
        $this->api('PUT', "notifications/$n/read", [], $t)->assertNoContent();
        DB::table('organization_members')->where('user_id', $u->id)->update(['active' => false]);
        $this->api('GET', 'partner/organizations', [], $t)->assertForbidden();
        $this->api('POST', 'auth/select-role', ['role' => 'WISATAWAN'], $t)->assertOk();
        $this->api('POST', 'partner/onboarding', $this->profile(), $t)->assertForbidden();
    }

    public function test_publishing_and_moderation_preserve_private_plans_and_public_revisions(): void
    {
        [$u,$t] = $this->account();
        $org = $this->partner($t);
        [, $b] = $this->account();
        $other = $this->partner($b);
        [, $traveler] = $this->account();
        $base = "partner/organizations/$org/destinations";
        $id = $this->api('POST', $base, ['content' => ['name' => 'Destinasi uji']], $t)->assertCreated()->json('data.id');
        $path = "$base/$id";
        $this->api('GET', $path, [], $b)->assertNotFound();
        $this->api('GET', "partner/organizations/$other/destinations/$id", [], $b)->assertNotFound();
        $this->api('GET', $path, [], $traveler)->assertForbidden();
        $this->api('POST', "$path/publish", ['version' => 1], $t)->assertUnprocessable();
        $this->api('GET', "destinations/$id")->assertNotFound();
        $content = ['summary' => 'Ringkasan', 'description' => 'Keterangan', 'address' => 'Alamat', 'region_id' => $this->profile()['region_id'], 'category_id' => DB::table('categories')->min('id'), 'latitude' => -0.91, 'longitude' => 100.35, 'google_maps_url' => 'https://www.google.com/maps?q=Padang'];
        foreach ([['latitude' => 91], ['longitude' => 182], ['google_maps_url' => 'https://example.test/maps']] as $bad) {
            $this->api('POST', "$path/draft", ['version' => 1, 'content' => array_replace($content, $bad)], $t)->assertUnprocessable();
        }
        $this->api('POST', "$path/draft", ['version' => 1, 'content' => $content], $t)->assertOk();
        $this->api('POST', "$path/publish", ['version' => 1], $t)->assertConflict();
        $this->api('POST', "$path/publish", ['version' => 2], $t)->assertOk();
        $this->api('GET', "destinations/$id")->assertJsonPath('data.google_maps_url', $content['google_maps_url']);
        $this->api('PUT', "me/favorites/$id", [], $traveler)->assertOk();
        $plan = $this->api('POST', 'me/itineraries', ['name' => 'Rencana', 'start_date' => '2026-12-10', 'end_date' => '2026-12-10', 'days' => [['date' => '2026-12-10', 'stops' => [['destination_id' => $id]]]]], $traveler)->assertCreated()->json('data.id');
        $this->api('POST', "$path/draft", ['version' => 3, 'content' => ['latitude' => -1.2]], $t)->assertOk();
        $this->api('GET', "destinations/$id")->assertJsonPath('data.latitude', -0.91);
        $this->api('PUT', "$path/status", ['operation_status' => 'TEMPORARILY_CLOSED'], $t)->assertUnprocessable();
        $this->api('PUT', "$path/status", ['operation_status' => 'TEMPORARILY_CLOSED', 'status_reason' => 'Pemeliharaan'], $b)->assertNotFound();
        $this->api('PUT', "$path/status", ['operation_status' => 'TEMPORARILY_CLOSED', 'status_reason' => 'Pemeliharaan'], $t)->assertOk();
        $this->api('POST', "$path/publish", ['version' => 4], $t)->assertOk();
        $this->api('GET', "destinations/$id")->assertJsonPath('data.latitude', -1.2)->assertJsonPath('data.operation_status', 'TEMPORARILY_CLOSED');
        $this->api('GET', "me/itineraries/$plan", [], $traveler)->assertJsonCount(1, 'data.warnings');
        $this->api('GET', 'destinations/recommendations')->assertJsonMissing(['id' => $id, 'name' => 'Destinasi uji']);
        [$admin,$a] = $this->account();
        $admin->roles()->attach(Role::where('code', 'SUPER_ADMIN')->firstOrFail(), ['status' => 'APPROVED']);
        $otp = TOTP::generate();
        $admin->forceFill(['mfa_secret' => $otp->getSecret()])->save();
        $this->api('GET', 'moderation/audit', [], $a)->assertForbidden();
        $a = $this->api('POST', 'auth/select-role', ['role' => 'SUPER_ADMIN', 'mfa_code' => $otp->now()], $a)->assertOk()->json('data.access_token');
        $restrict = "moderation/destinations/$id/restrict";
        $this->api('POST', $restrict, [], $a)->assertUnprocessable();
        $this->api('POST', $restrict, ['reason' => 'Pemeriksaan'], $a)->assertNoContent();
        $this->api('GET', "destinations/$id")->assertNotFound();
        $this->api('GET', 'destinations/map')->assertJsonMissing(['name' => 'Destinasi uji']);
        $this->api('GET', 'me/favorites', [], $traveler)->assertJsonCount(0, 'data');
        $this->api('GET', "me/itineraries/$plan", [], $traveler)->assertJsonPath('data.days.0.stops.0.destination_name', 'Destinasi tidak tersedia');
        $this->api('POST', "$path/archive", ['version' => 5], $t)->assertOk();
        $this->api('POST', "$path/publish", ['version' => 6], $t)->assertForbidden();
        $this->api('POST', "moderation/organizations/$org/restrict", ['reason' => 'Pembatasan'], $a)->assertNoContent();
        $this->api('POST', "$path/draft", ['version' => 6, 'content' => ['name' => 'Nama']], $t)->assertForbidden();
        $this->api('POST', "moderation/organizations/$org/restore", ['reason' => 'Selesai'], $a)->assertNoContent();
        $this->api('GET', "destinations/$id")->assertNotFound();
        $this->api('POST', 'auth/select-role', ['role' => 'POKDARWIS'], $t)->assertOk();
        $this->api('POST', "$path/publish", ['version' => 6], $t)->assertForbidden();
        $this->api('POST', "moderation/destinations/$id/restore", ['reason' => 'Selesai'], $a)->assertNoContent();
        $this->api('POST', "$path/publish", ['version' => 6], $t)->assertOk();
        $this->api('GET', 'me/favorites', [], $traveler)->assertJsonPath('data.0.id', $id);
        $this->assertDatabaseCount('itinerary_stops', 1);
        $library = "organizations/$org/destinations/$id/media";
        $gallery = [];
        foreach (['jpg', 'mp4'] as $format) {
            $file = sys_get_temp_dir().'/'.Str::uuid().'.'.$format;
            try {
                (new Process(['ffmpeg', '-v', 'error', '-f', 'lavfi', '-i', 'color=c=red:s=32x32:d=0.2', '-threads', '1', ...($format === 'jpg' ? ['-frames:v', '1'] : ['-c:v', 'libx264']), '-y', $file]))->mustRun();
                $asset = $this->api('POST', $library, ['request_id' => (string) Str::uuid(), 'format' => $format, 'bytes' => filesize($file)], $t)->assertCreated()->json('data.id');
                $this->api('POST', "assets/$asset/upload", ['file' => new UploadedFile($file, "uji.$format", test: true)], $t)->assertAccepted();
                $this->artisan('queue:work', ['connection' => 'database', '--queue' => 'media', '--once' => true])->assertExitCode(0);
                $this->api('GET', "assets/$asset", [], $t)->assertJsonPath('data.status', 'ready');
                $gallery[] = ['id' => $asset, 'cover' => $format === 'jpg', 'alt' => 'Media pengujian'];
            } finally {
                if (is_file($file)) {
                    unlink($file);
                }
            }
        }
        $this->api('POST', "$path/draft", ['version' => 7, 'content' => ['gallery' => $gallery]], $t)->assertOk();
        $this->api('GET', "destinations/$id")->assertJsonCount(0, 'data.media');
        $this->api('POST', "$path/publish", ['version' => 8], $t)->assertOk();
        $this->api('GET', "destinations/$id")->assertJsonPath('data.media.0.cover', true)->assertJsonPath('data.operation_status', 'TEMPORARILY_CLOSED');
        $this->api('POST', "$path/draft", ['version' => 9, 'content' => ['gallery' => array_reverse($gallery)]], $t)->assertOk();
        $this->api('GET', "destinations/$id")->assertJsonPath('data.media.0.type', 'image');
        $this->api('POST', "$path/publish", ['version' => 10], $t)->assertOk();
        $this->api('GET', "destinations/$id")->assertJsonPath('data.media.0.type', 'video');
        $this->api('POST', "moderation/catalog/assets/$asset/restrict", ['reason' => 'Uji pembatasan aset'], $a)->assertNoContent();
        $this->api('GET', "media/$asset/content")->assertNotFound();
        $this->api('GET', "destinations/$id")->assertJsonCount(1,'data.media');
        $this->api('POST',"$path/publish",['version' => 11],$t)->assertUnprocessable();
    }
}
