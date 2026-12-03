<?php

namespace Tests\Feature;

use App\Models\Destination;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use OTPHP\TOTP;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class PublicEcosystemTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function api($method, $path, $body = [], $token = null)
    {
        app('auth')->forgetGuards();

        return $this->json($method, '/api/v1/'.$path, $body, $token ? ['Authorization' => 'Bearer '.$token] : []);
    }

    private function account(bool $admin = false): array
    {
        $user = User::factory()->create(['password' => 'Sandi pengujian lokal']);
        $user->roles()->attach(Role::where('code', 'WISATAWAN')->firstOrFail(), ['status' => 'APPROVED']);
        $token = $this->api('POST', 'auth/login', ['email' => $user->email, 'password' => 'Sandi pengujian lokal'])->assertOk()->json('data.access_token');
        if ($admin) {
            $otp = TOTP::generate();
            $user->forceFill(['mfa_secret' => $otp->getSecret()])->save();
            $user->roles()->attach(Role::where('code', 'SUPER_ADMIN')->firstOrFail(), ['status' => 'APPROVED']);
            $token = $this->api('POST', 'auth/select-role', ['role' => 'SUPER_ADMIN', 'mfa_code' => $otp->now()], $token)->assertOk()->json('data.access_token');
        }

        return [$user, $token];
    }

    public function test_affiliation_is_checked_independent_of_active_role_and_aggregates_follow_visibility(): void
    {
        [$owner,$a] = $this->account();
        [$member,$b] = $this->account();
        [, $c] = $this->account();
        [, $admin] = $this->account(true);
        $d = Destination::published()->firstOrFail();
        $org = $d->organization;
        $org->update(['founder_id' => $owner->id]);
        $member->organizations()->attach($org, ['membership_role' => 'MEMBER']);
        $base = "me/destinations/$d->id/review";
        $body = ['rating' => 5, 'body' => 'Ulasan wisatawan'];
        $this->api('PUT', $base, $body)->assertUnauthorized();
        $this->api('PUT', $base, $body, $a)->assertForbidden();
        $this->api('PUT', $base, $body, $b)->assertForbidden();
        $this->api('PUT', $base, ['rating' => 6, 'body' => 'Uji'], $c)->assertUnprocessable();
        $id = $this->api('PUT', $base, $body, $c)->assertCreated()->json('data.id');
        $this->api('PUT', $base, ['rating' => 3, 'body' => 'Perubahan'], $c)->assertOk()->assertJsonPath('data.id', $id);
        $this->api('GET', "destinations/$d->id")->assertJsonPath('data.rating_average', 3)->assertJsonPath('data.rating_count', 1);
        $this->api('DELETE', $base, [], $a)->assertNotFound();
        $report = ['resource_type' => 'review', 'resource_id' => (string) $id, 'category' => 'informasi', 'description' => 'Periksa informasi'];
        $this->api('POST', 'me/reports', $report, $a)->assertCreated();
        $this->api('POST', 'me/reports', $report, $a)->assertConflict();
        $this->api('POST', 'me/reports', $report, $b)->assertCreated();
        $this->api('GET', 'me/reports', [], $c)->assertJsonCount(0, 'data');
        $this->api('GET', "destinations/$d->id/reviews")->assertJsonCount(1, 'data');
        $case = $this->api('GET', 'administration/cases', [], $admin)->assertJsonCount(1, 'data')->json('data.0.id');
        $mod = "administration/cases/$case";
        $this->api('POST', "$mod/hide", ['reason' => 'Uji moderasi'], $c)->assertForbidden();
        $this->api('POST', "$mod/hide", ['reason' => 'Uji moderasi'], $admin)->assertOk();
        $this->api('GET', "destinations/$d->id")->assertJsonPath('data.rating_average', null)->assertJsonPath('data.rating_count', 0);
        $this->api('PUT', $base, $body, $c)->assertForbidden();
        $this->api('DELETE', $base, [], $c)->assertForbidden();
        $this->api('POST', "$mod/restore", ['reason' => 'Pemulihan'], $admin)->assertOk();
        $this->api('POST', "$mod/resolve", ['reason' => 'Penanganan selesai'], $admin)->assertOk();
        $this->api('GET', 'me/reports', [], $a)->assertJsonPath('data.0.status', 'resolved');
        $this->api('DELETE', $base, [], $c)->assertNoContent();
        $this->api('GET', "destinations/$d->id")->assertJsonPath('data.rating_count', 0);
    }

    public function test_ticket_scope_internal_notes_and_state_machine(): void
    {
        [, $a] = $this->account();
        [, $b] = $this->account();
        [, $admin] = $this->account(true);
        $id = $this->api('POST', 'me/tickets', ['category' => 'teknis', 'subject' => 'Uji tiket', 'description' => 'Masalah contoh'], $a)->assertCreated()->json('data.id');
        $this->api('GET', "me/tickets/$id", [], $b)->assertNotFound();
        $this->api('GET', 'administration/tickets', [], $a)->assertForbidden();
        $path = "administration/tickets/$id/updates";
        $reason = ['message' => 'Penanganan'];
        $this->api('POST', $path, $reason + ['status' => 'closed'], $admin)->assertConflict();
        $this->api('POST', $path, $reason + ['status' => 'in_progress'], $admin)->assertOk();
        $this->api('POST', $path, ['message' => 'Catatan terbatas', 'status' => 'in_progress', 'internal' => true], $admin)->assertOk();
        $this->api('GET', "me/tickets/$id", [], $a)->assertJsonMissing(['message' => 'Catatan terbatas']);
        $this->api('POST', $path, $reason + ['status' => 'awaiting_user'], $admin)->assertOk();
        $this->api('POST', "me/tickets/$id/updates", $reason + ['status' => 'in_progress'], $a)->assertOk();
        $this->api('POST', $path, $reason + ['status' => 'resolved'], $admin)->assertOk();
        $this->api('POST', "me/tickets/$id/updates", $reason + ['status' => 'open'], $a)->assertOk();
    }

    public function test_editorial_revision_privacy_and_event_schedule(): void
    {
        [,$admin] = $this->account(true);
        [, $a] = $this->account();
        $base = 'administration/editorial/event';
        $this->api('POST', $base, ['title' => 'Uji'], $a)->assertForbidden();
        $id = $this->api('POST', $base, ['title' => 'DEMO festival'], $admin)->assertCreated()->json('data.id');
        $p = "$base/$id";
        $public = "editorial/event/$id";
        $data = ['category' => 'budaya', 'body' => 'Kegiatan uji', 'event_status' => 'scheduled', 'venue' => 'Tempat uji', 'address' => 'Alamat uji', 'organizer' => 'Panitia uji', 'start_at' => '2027-01-10T09:00', 'end_at' => '2027-01-10T12:00'];
        $this->api('GET', $public)->assertNotFound();
        $this->api('POST', "$p/draft", ['version' => 1, 'content' => array_merge($data, ['end_at' => '2026-10-01T12:00'])], $admin)->assertUnprocessable();
        $this->api('POST', "$p/draft", ['version' => 1, 'content' => $data], $admin)->assertOk();
        $this->api('POST', "$p/publish", ['version' => 2], $admin)->assertOk();
        $this->api('POST', "$p/draft", ['version' => 3, 'content' => ['title' => 'Judul privat', 'event_status' => 'cancelled']], $admin)->assertOk();
        $this->api('GET', $public)->assertJsonPath('data.title', 'DEMO festival');
        $this->api('POST', "$p/publish", ['version' => 3], $admin)->assertConflict();
        $this->api('POST', "$p/publish", ['version' => 4], $admin)->assertOk();
        $this->api('GET', 'editorial/event?upcoming=1')->assertJsonCount(0, 'data');
        $this->api('GET', $public)->assertJsonPath('data.event_status', 'cancelled');
        $this->api('POST', "$p/archive", ['version' => 5], $admin)->assertOk();
        $this->api('GET', $public)->assertNotFound();
    }

    public function test_admin_account_actions_are_audited_scoped_and_revoke_sessions(): void
    {
        [$u,$a] = $this->account();
        [$root,$admin] = $this->account(true);
        $this->api('GET', 'administration/users', [], $a)->assertForbidden();
        $base = 'administration/users/'.$u->id;
        $detail = $this->api('GET', $base, [], $admin)->assertOk()->json();
        $this->assertArrayNotHasKey('password', $detail['data']);
        $this->assertArrayNotHasKey('mfa_secret', $detail['data']);
        $reason = ['reason' => 'Penanganan uji'];
        $this->api('POST', "administration/users/$root->id/suspend", $reason, $admin)->assertForbidden();
        $this->api('POST', "$base/suspend", $reason, $admin)->assertNoContent();
        $this->api('GET', 'me/reviews', [], $a)->assertUnauthorized();
        $this->api('POST', "$base/restore", $reason, $admin)->assertNoContent();
        $grant = $detail['grants'][0]['id'];
        $this->api('POST', "$base/role-suspend", $reason + ['grant_id' => $grant], $admin)->assertNoContent();
        $this->api('POST', "$base/role-restore", $reason + ['grant_id' => $grant], $admin)->assertNoContent();
        $this->assertDatabaseHas('user_roles', ['id' => $grant, 'status' => 'APPROVED']);
        $this->api('GET', 'administration/audit?action=akun_suspend', [], $admin)->assertJsonCount(1, 'data');
        $this->api('GET', 'administration/overview?days=7', [], $admin)->assertOk()->assertJsonStructure(['users', 'organizations', 'ratings', 'editorial_views']);
        $this->api('GET', 'administration/overview?days=999', [], $admin)->assertUnprocessable();
    }

    public function test_shared_cms_filters_metadata_settings_and_master_data(): void
    {
        [, $admin] = $this->account(true);
        [, $traveler] = $this->account();
        foreach (['news', 'culture', 'faq'] as $kind) {
            $base = "administration/editorial/$kind";
            $id = $this->api('POST', $base, ['title' => 'DEMO kabar'], $admin)->assertCreated()->json('data.id');
            $body = ['summary' => 'Pengujian', 'author' => 'Tim uji', 'source' => 'Sumber uji', 'source_url' => 'https://example.test/sumber', 'category' => 'uji', 'body' => 'Isi teks biasa'];
            $this->api('POST', "$base/$id/draft", ['version' => 1, 'content' => $body], $admin)->assertOk();
            $this->api('GET', "editorial/$kind/$id")->assertNotFound();
            $this->api('POST', "$base/$id/publish", ['version' => 2], $admin)->assertOk();
            $this->api('GET', "editorial/$kind?q=kabar&category=uji")->assertJsonCount(1, 'data')->assertJsonPath('data.0.kind', $kind);
            $this->api('GET', "editorial/$kind/$id")->assertJsonPath('data.source', 'Sumber uji');
            $this->api('POST', "$base/$id/archive", ['version' => 3], $admin)->assertOk();
            $this->api('GET', "editorial/$kind/$id")->assertNotFound();
        }
        $this->api('PUT', 'administration/settings', ['support_email' => 'uji@example.test', 'reason' => 'Uji'], $admin)->assertOk();
        $this->api('PUT', 'administration/settings', ['support_email' => 'uji@example.test', 'reason' => 'Uji'], $traveler)->assertForbidden();
        $data = ['name' => 'DEMO fasilitas', 'active' => true, 'position' => 1, 'reason' => 'Uji'];
        $id = $this->api('POST', 'administration/master/facilities', $data, $admin)->assertOk()->json('data.id');
        $this->api('GET', 'facilities')->assertJsonFragment(['name' => 'DEMO fasilitas']);
        $this->api('POST', "administration/master/facilities/$id", array_replace($data, ['active' => false]), $admin)->assertOk();
        $this->api('GET', 'facilities')->assertJsonMissing(['name' => 'DEMO fasilitas']);
    }

    public function test_editorial_cover_reuses_worker_and_revokes_media_on_archive(): void
    {
        Storage::fake('local');
        [,$admin] = $this->account(true);
        [,$other] = $this->account();
        $id = $this->api('POST', 'administration/editorial/news', ['title' => 'DEMO berita'], $admin)->assertCreated()->json('data.id');
        $file = tempnam(sys_get_temp_dir(), 'gambar');
        try {
            (new Process(['ffmpeg', '-v', 'error', '-f', 'lavfi', '-i', 'color=s=32x32', '-frames:v', '1', '-threads', '1', '-f', 'image2', '-c:v', 'png', '-y', $file]))->mustRun();
            $asset = $this->api('POST', "administration/editorial-media/$id", ['request_id' => (string) Str::uuid(), 'format' => 'png', 'bytes' => filesize($file)], $admin)->assertCreated()->json('data.id');
            $this->api('GET', "assets/$asset", [], $other)->assertForbidden();
            $this->api('POST', "assets/$asset/upload", ['file' => new UploadedFile($file, 'uji.png', test: true)], $admin)->assertAccepted();
            $this->artisan('queue:work', ['connection' => 'database', '--queue' => 'media', '--once' => true])->assertExitCode(0);
            $this->api('GET', "assets/$asset", [], $admin)->assertJsonPath('data.status', 'ready');
            $this->api('GET', "moderation/catalog/assets/$asset/preview/thumbnail", [], $other)->assertForbidden();
            $this->api('GET', "moderation/catalog/assets/$asset/preview/thumbnail", [], $admin)->assertOk();
            $this->api('GET', "moderation/catalog/assets/$asset", [], $admin)->assertJsonPath('data.editorial_entry_id', $id);
            $path = "administration/editorial/news/$id";
            $this->api('POST', "$path/draft", ['version' => 1, 'content' => ['author' => 'Tim uji', 'source' => 'Uji', 'category' => 'uji', 'summary' => 'Ringkasan', 'body' => 'Isi', 'gallery' => [['id' => $asset, 'cover' => true]]]], $admin)->assertOk();
            $this->api('GET', "media/$asset/content")->assertNotFound();
            $this->api('POST', "$path/publish", ['version' => 2], $admin)->assertOk();
            $this->api('GET', "editorial/news/$id")->assertJsonPath('data.gallery.0.cover', true);
            $this->api('GET', "media/$asset/content")->assertOk();
            $this->api('POST', "$path/archive", ['version' => 3], $admin)->assertOk();
            $this->api('GET', "media/$asset/content")->assertNotFound();
        } finally {
            unlink($file);
        }
    }

    public function test_partner_statistics_scope_period_and_activity_counts(): void
    {
        [,$a] = $this->account();
        [,$b] = $this->account();
        [,$admin] = $this->account(true);
        $region = DB::table('regions')->min('id');
        $category = DB::table('categories')->min('id');
        $profile = ['name' => 'DEMO kelompok', 'description' => 'Profil', 'region_id' => $region, 'address' => 'Alamat', 'contact_name' => 'Pengelola', 'contact' => '08110000000', 'category' => 'kuliner'];
        foreach ([$a, $b] as $token) {
            $org = $this->api('POST', 'partner/onboarding', $profile, $token)->assertCreated()->json('data.id');
            $this->api('POST', 'umkm/onboarding', $profile, $token)->assertCreated();
            $this->api('POST', 'auth/select-role', ['role' => 'POKDARWIS'], $token)->assertOk();
            if ($token === $a) {
                $owner = $org;
            }
        }
        $content = ['name' => 'DEMO analitik', 'summary' => 'Uji', 'description' => 'Uji', 'address' => 'Alamat', 'region_id' => $region, 'category_id' => $category, 'contact' => '08110000000', 'latitude' => -0.9, 'longitude' => 100.4];
        $path = "partner/organizations/$owner/destinations";
        $id = $this->api('POST', $path, ['content' => $content], $a)->assertCreated()->json('data.id');
        $this->api('POST', "$path/$id/publish", ['version' => 1], $a)->assertOk();
        $this->api('GET', "destinations/$id")->assertOk();
        $this->api('POST', "destinations/$id/contact")->assertNoContent();
        $stats = "partner/organizations/$owner/statistics";
        $this->api('GET', $stats.'?days=1', [], $a)->assertOk()->assertJsonFragment(['label' => 'detail_dilihat', 'total' => 1]);
        $this->api('GET', $stats.'?region_id='.$region, [], $b)->assertNotFound();
        $this->api('GET', $stats.'?days=90', [], $a)->assertUnprocessable();
        foreach ([$a, $b] as $t) {
            $this->api('POST', 'auth/select-role', ['role' => 'UMKM'], $t)->assertOk();
        }
        $merchant = $this->api('GET', 'umkm/organizations', [], $a)->json('data.0.id');
        $this->api('GET', "umkm/organizations/$merchant/statistics", [], $b)->assertNotFound();
        $this->api('GET', "umkm/organizations/$merchant/statistics", [], $a)->assertOk()->assertJsonCount(0, 'actions');
        $items = "umkm/organizations/$merchant/entries";
        $profileId = $this->api('GET', $items, [], $a)->json('data.0.id');
        $this->api('POST', "$items/$profileId/publish", ['version' => 1], $a)->assertOk();
        $product = $this->api('POST', $items, ['name' => 'Produk DEMO'], $a)->assertCreated()->json('data.id');
        $this->api('POST', "$items/$product/draft", ['version' => 1, 'content' => ['description' => 'Uji', 'category' => 'kuliner', 'availability' => 'tersedia']], $a)->assertOk();
        $this->api('POST', "$items/$product/publish", ['version' => 2], $a)->assertOk();
        $this->api('GET', "businesses/$profileId")->assertOk();
        $this->api('GET', "businesses/$product")->assertOk();
        $this->api('POST', "businesses/$product/contact/telephone")->assertOk();
        $this->api('GET', "umkm/organizations/$merchant/statistics?days=1", [], $a)->assertJsonPath('top_products.0.total', 2)->assertJsonPath('profile_actions.0.total', 1);
        $otherRegion = DB::table('regions')->where('id', '!=', $region)->min('id');
        $this->api('GET', 'administration/overview?region_id='.$otherRegion, [], $admin)->assertOk()->assertJsonPath('product_count', 0)->assertJsonCount(0, 'destination_activity.actions');
        $this->api('GET', 'notifications', [], $a)->assertJsonFragment(['action' => 'product.publish']);
        $this->api('POST', 'auth/select-role', ['role' => 'WISATAWAN'], $a)->assertOk();
        $this->api('GET', 'notifications', [], $a)->assertJsonMissing(['action' => 'product.publish']);
        [,$traveler] = $this->account();
        $this->api('PUT', "me/favorites/$id", [], $traveler)->assertOk();
        $date = now()->addDay()->toDateString();
        $this->api('POST', 'me/itineraries', ['name' => 'Uji privat', 'start_date' => $date, 'end_date' => $date, 'days' => [['date' => $date, 'stops' => [['destination_id' => $id, 'visit_time' => '09:00', 'duration_minutes' => 30]]]]], $traveler)->assertCreated();
        $this->api('GET', $stats, [], $b)->assertForbidden();
        $this->api('GET', 'administration/overview', [], $admin)->assertJsonPath('itineraries', 1)->assertJsonPath('favorites', 1)->assertJsonMissing(['name' => 'Uji privat']);
        $this->api('GET', 'administration/overview?region_id='.$region, [], $admin)->assertOk()->assertJsonFragment(['label' => 'kontak_diklik', 'total' => 1]);
    }

    public function test_notifications_are_scoped_to_recipient_and_current_admin_role(): void
    {
        [, $a] = $this->account();
        [, $b] = $this->account();
        [, $admin] = $this->account(true);
        $id = $this->api('POST', 'me/tickets', ['category' => 'saran', 'subject' => 'Uji notifikasi', 'description' => 'Catatan uji'], $a)->json('data.id');
        $notice = $this->api('GET', 'notifications', [], $admin)->assertJsonPath('unread', 1)->json('data.data.0.id');
        $this->api('PUT', "notifications/$notice/read", [], $b)->assertNotFound();
        $this->api('POST', "administration/tickets/$id/updates", ['status' => 'in_progress', 'message' => 'Ditangani'], $admin)->assertOk();
        $this->api('GET', 'notifications', [], $a)->assertJsonPath('unread', 1);
        $this->api('PUT', 'notifications/read-all', [], $a)->assertNoContent();
        $this->api('GET', 'notifications', [], $a)->assertJsonPath('unread', 0);
        $this->api('GET', 'notifications', [], $b)->assertJsonPath('unread', 0);
        $response = $this->api('POST', 'auth/select-role', ['role' => 'WISATAWAN'], $admin)->assertOk();
        $switched = $response->json('data.access_token') ?? $admin;
        $this->api('GET', 'notifications', [], $switched)->assertJsonPath('unread', 0);
        $this->api('GET', 'administration/audit', [], $switched)->assertForbidden();
    }
}
