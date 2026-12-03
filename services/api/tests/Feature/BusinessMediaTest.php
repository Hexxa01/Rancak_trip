<?php

namespace Tests\Feature;

use App\Models\MediaAsset;
use App\Models\Organization;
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

class BusinessMediaTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function requestApi($method, $path, $data = [], $token = null)
    {
        app('auth')->forgetGuards();

        return $this->json($method, '/api/v1/'.$path, $data, $token ? ['Authorization' => 'Bearer '.$token] : []);
    }

    private function login(): string
    {
        $u = User::factory()->create(['password' => 'Sandi pengujian lokal']);
        $u->roles()->attach(Role::where('code', 'WISATAWAN')->firstOrFail(), ['status' => 'APPROVED']);

        return $this->requestApi('POST', 'auth/login', ['email' => $u->email, 'password' => 'Sandi pengujian lokal'])->assertOk()->json('data.access_token');
    }

    private function adminSession(): string
    {
        $admin = User::factory()->create(['password' => 'Sandi pengujian lokal']);
        $otp = TOTP::generate();
        $admin->forceFill(['mfa_secret' => $otp->getSecret()])->save();
        foreach (['WISATAWAN', 'SUPER_ADMIN'] as $role) {
            $admin->roles()->attach(Role::where('code', $role)->firstOrFail(), ['status' => 'APPROVED']);
        }
        $token = $this->requestApi('POST', 'auth/login', ['email' => $admin->email, 'password' => 'Sandi pengujian lokal'])->assertOk()->json('data.access_token');
        $token = $this->requestApi('POST', 'auth/select-role', ['role' => 'SUPER_ADMIN', 'mfa_code' => $otp->now()], $token)->assertOk()->json('data.access_token');

        return $token;
    }

    private function profile(): array
    {
        return ['name' => 'Kedai uji', 'category' => 'kuliner', 'description' => 'Kuliner lokal', 'region_id' => DB::table('regions')->min('id'), 'address' => 'Alamat', 'contact_name' => 'Pengelola', 'contact' => '08110000000'];
    }

    private function merchant(string $token): array
    {
        $org = $this->requestApi('POST', 'umkm/onboarding', $this->profile(), $token)->assertCreated()->json('data.id');
        $this->requestApi('POST', 'umkm/onboarding', $this->profile(), $token)->assertOk()->assertJsonPath('data.id', $org);
        $this->requestApi('POST', 'auth/select-role', ['role' => 'UMKM'], $token)->assertOk();
        $base = "umkm/organizations/$org/entries";
        $profile = $this->requestApi('GET', $base, [], $token)->assertOk()->json('data.0.id');

        return [$org, $base, $profile];
    }

    public function test_multi_role_scope_draft_publication_effective_visibility_and_contact(): void
    {
        $t = $this->login();
        $this->requestApi('POST', 'partner/onboarding', $this->profile(), $t)->assertCreated();
        [$org,$base,$profile] = $this->merchant($t);
        $other = $this->login();
        $this->merchant($other);
        $this->requestApi('GET', "$base/$profile", [], $other)->assertNotFound();
        $this->requestApi('GET', "umkm/organizations/$org/analytics", [], $other)->assertNotFound();
        $p = $this->requestApi('POST', $base, ['name' => 'Produk uji'], $t)->assertCreated()->json('data.id');
        $path = "$base/$p";
        $this->requestApi('POST', "$path/publish", ['version' => 1], $t)->assertUnprocessable();
        $this->requestApi('POST', "$path/draft", ['version' => 1, 'content' => ['price_idr' => -1]], $t)->assertUnprocessable();
        $this->requestApi('POST', "$path/delete", ['version' => 1], $other)->assertNotFound();
        $this->requestApi('POST', "$path/draft", ['version' => 1, 'content' => ['category' => 'kuliner', 'availability' => 'tersedia', 'description' => 'Produk lokal']], $t)->assertOk();
        $this->requestApi('POST', "$path/publish", ['version' => 1], $t)->assertConflict();
        $this->requestApi('POST', "$path/publish", ['version' => 2], $t)->assertOk();
        $this->requestApi('GET', "businesses/$p")->assertNotFound();
        $this->requestApi('POST', "$base/$profile/publish", ['version' => 1], $t)->assertOk();
        $this->requestApi('GET', "businesses/$p")->assertOk()->assertJsonPath('data.name', 'Produk uji');
        $this->requestApi('POST', "businesses/$p/contact/telephone")->assertOk()->assertJsonPath('data.url', 'tel:08110000000');
        $this->requestApi('GET', 'businesses?kind=product&min_price=1')->assertJsonCount(0, 'data');
        $this->requestApi('POST', "$path/draft", ['version' => 3, 'content' => ['name' => 'Revisi privat', 'price_idr' => 5000]], $t)->assertOk();
        $this->requestApi('GET', "businesses/$p")->assertJsonPath('data.name', 'Produk uji');
        $this->requestApi('GET', "businesses/$p")->assertJsonPath('data.price_idr', null);
        $this->requestApi('POST', "$path/publish", ['version' => 4], $t)->assertOk();
        $this->requestApi('GET', "businesses/$p")->assertJsonPath('data.price_idr', 5000);
        $this->requestApi('GET', "umkm/organizations/$org/analytics", [], $t)->assertJsonFragment(['action' => 'telephone', 'total' => 1]);
        $this->requestApi('POST', "$base/$profile/archive", ['version' => 2], $t)->assertOk();
        $this->requestApi('GET', "businesses/$p")->assertNotFound();
        $admin = $this->adminSession();
        $this->requestApi('POST', "moderation/catalog/entries/$p/restrict", ['reason' => 'Pembatasan'], $admin)->assertNoContent();
        $this->requestApi('POST', "$base/$profile/publish", ['version' => 3], $t)->assertOk();
        $this->requestApi('POST', "$path/publish", ['version' => 5], $t)->assertForbidden();
        $this->requestApi('GET', "businesses/$p")->assertNotFound();
        Organization::findOrFail($org)->update(['verification_status' => 'SUSPENDED']);
        $this->requestApi('GET', "businesses/$profile")->assertNotFound();
        $this->requestApi('POST', $base, ['name' => 'Percobaan'], $t)->assertForbidden();
    }

    public function test_real_image_video_derivatives_persistent_queue_and_revocation(): void
    {
        Storage::fake('local');
        $t = $this->login();
        [$org,$base,$profile] = $this->merchant($t);
        $gallery = [];
        $other = $this->login();
        $this->merchant($other);
        foreach (['png', 'jpg', 'webp', 'mp4'] as $format) {
            $file = sys_get_temp_dir().'/media-'.Str::uuid().'.'.$format;
            try {
                (new Process(['ffmpeg', '-v', 'error', '-f', 'lavfi', '-i', 'color=c=green:s=64x64:d=0.4', '-threads', '1', ...($format === 'mp4' ? ['-c:v', 'libx264'] : ['-frames:v', '1']), '-y', $file]))->mustRun();
                $body = ['bytes' => filesize($file), 'format' => $format, 'request_id' => (string) Str::uuid()];
                $url = "organizations/$org/entries/$profile/media";
                $id = $this->requestApi('POST', $url, $body, $t)->assertCreated()->json('data.id');
                $this->requestApi('POST', $url, $body, $t)->assertOk()->assertJsonPath('data.id', $id);
                $this->requestApi('GET', "media/$id/content")->assertNotFound();
                $this->requestApi('GET', "assets/$id/thumbnail", [], $other)->assertNotFound();
                $this->requestApi('GET', "media/$id/original")->assertNotFound();
                $this->requestApi('POST', "assets/$id/remove", [], $other)->assertNotFound();
                $upload = new UploadedFile($file, "../nama berkas (DEMO).$format", test: true);
                $this->requestApi('POST', "assets/$id/upload", ['file' => $upload], $t)->assertAccepted();
                $this->requestApi('POST', "assets/$id/upload", [], $t)->assertOk();
                $this->assertDatabaseHas('jobs', ['queue' => 'media']);
                $this->artisan('queue:work', ['connection' => 'database', '--queue' => 'media', '--once' => true])->assertExitCode(0);
                $asset = MediaAsset::findOrFail($id);
                $this->assertSame('ready', $asset->status);
                $this->assertSame(64, $asset->width);
                $this->assertSame('image/jpeg', (new \finfo(FILEINFO_MIME_TYPE))->buffer(Storage::disk(config('media.disk'))->get($asset->key('thumbnail'))));
                $this->requestApi('GET', "media/$id/content")->assertNotFound();
                $gallery[] = ['id' => $id, 'alt' => 'Media uji'];
            } finally {
                if (file_exists($file)) {
                    unlink($file);
                }
            }
        }
        $this->requestApi('POST', "$base/$profile/draft", ['version' => 1, 'content' => ['gallery' => $gallery]], $t)->assertOk();
        $this->requestApi('POST', "$base/$profile/publish", ['version' => 2], $t)->assertOk();
        $this->requestApi('GET', "businesses/$profile")->assertJsonCount(4, 'data.gallery');
        $this->requestApi('GET', "media/$id/content")->assertOk()->assertHeader('Content-Type', 'video/mp4')->assertHeader('Cache-Control', 'no-store, private');
        $token = $this->adminSession();
        $restriction = "moderation/catalog/assets/$id/restrict";
        $this->requestApi('POST', $restriction, ['reason' => 'Uji moderasi'], $t)->assertForbidden();
        $this->requestApi('POST', $restriction, [], $token)->assertUnprocessable();
        $this->requestApi('POST', $restriction, ['reason' => 'Uji moderasi'], $token)->assertNoContent();
        $this->requestApi('POST', "$base/$profile/publish", ['version' => 3], $t)->assertUnprocessable();
        $this->requestApi('GET', "media/$id/content")->assertNotFound();
        $this->requestApi('GET', "businesses/$profile")->assertJsonCount(3, 'data.gallery');
        $this->requestApi('POST', "moderation/catalog/assets/$id/restore", ['reason' => 'Uji selesai'], $token)->assertNoContent();
        $this->requestApi('GET', "media/$id/content")->assertOk();
        $this->requestApi('POST', "moderation/catalog/entries/$profile/restrict", ['reason' => 'Uji profil'], $token)->assertNoContent();
        $this->requestApi('GET', "media/$id/content")->assertNotFound();
        $this->requestApi('POST', "moderation/catalog/entries/$profile/restore", ['reason' => 'Selesai'], $token)->assertNoContent();
        Organization::findOrFail($org)->update(['verification_status' => 'SUSPENDED']);
        $this->requestApi('GET', 'media/'.$gallery[0]['id'].'/thumbnail')->assertNotFound();
    }

    public function test_invalid_files_expiry_scope_and_quota(): void
    {
        Storage::fake('local');
        $t = $this->login();
        [$org,,$profile] = $this->merchant($t);
        $url = "organizations/$org/entries/$profile/media";
        $bytes = 'Berkas uji bukan gambar';
        $data = ['bytes' => strlen($bytes), 'format' => 'jpg', 'request_id' => (string) Str::uuid()];
        $this->requestApi('POST', $url, $data)->assertUnauthorized();
        $this->requestApi('POST', $url, $data + ['storage_key' => 'dipilih-client'], $t)->assertUnprocessable();
        $this->requestApi('POST', $url, array_replace($data, ['bytes' => 10485761]), $t)->assertUnprocessable();
        $this->requestApi('POST', $url, array_replace($data, ['format' => 'svg']), $t)->assertUnprocessable();
        $id = $this->requestApi('POST', $url, $data, $t)->assertCreated()->json('data.id');
        $this->requestApi('POST', "assets/$id/upload", ['file' => UploadedFile::fake()->createWithContent('a.txt', $bytes)], $t)->assertUnprocessable();
        $this->requestApi('POST', "assets/$id/upload", ['file' => new UploadedFile(($fake = UploadedFile::fake()->createWithContent('a.jpg', $bytes))->getPathname(), 'a.jpg', 'text/plain', test: true)], $t)->assertUnprocessable();
        $this->requestApi('POST', "assets/$id/upload", ['file' => UploadedFile::fake()->createWithContent('a.jpg', $bytes)], $t)->assertAccepted();
        $this->artisan('queue:work', ['connection' => 'database', '--queue' => 'media', '--once' => true])->assertExitCode(0);
        $this->assertDatabaseHas('media_assets', ['id' => $id, 'status' => 'failed']);
        $this->requestApi('POST', "assets/$id/retry", [], $t)->assertOk();
        $this->artisan('queue:work', ['connection' => 'database', '--queue' => 'media', '--once' => true])->assertExitCode(0);
        $this->requestApi('GET', "assets/$id", [], $t)->assertJsonPath('data.attempts', 2)->assertJsonPath('data.status', 'failed');
        $this->requestApi('GET', "media/$id/content")->assertNotFound();
        $data['request_id'] = (string) Str::uuid();
        $id = $this->requestApi('POST', $url, $data, $t)->assertCreated()->json('data.id');
        MediaAsset::findOrFail($id)->update(['expires_at' => now()->subMinute()]);
        $this->requestApi('POST', "assets/$id/upload", [], $t)->assertStatus(410);
        $this->artisan('media:expire')->assertExitCode(0);
        $this->assertSoftDeleted('media_assets', ['id' => $id]);
    }

    public function test_video_duration_and_organization_quota_are_enforced(): void
    {
        Storage::fake('local');
        $t = $this->login();
        [$org,,$profile] = $this->merchant($t);
        $path = "organizations/$org/entries/$profile/media";
        $file = sys_get_temp_dir().'/'.Str::uuid().'.mp4';
        try {
            (new Process(['ffmpeg', '-v', 'error', '-f', 'lavfi', '-i', 'color=s=32x32:r=1:d=61', '-threads', '1', '-c:v', 'libx264', '-y', $file]))->mustRun();
            $data = ['request_id' => (string) Str::uuid(), 'bytes' => filesize($file), 'format' => 'mp4'];
            $id = $this->requestApi('POST', $path, $data, $t)->assertCreated()->json('data.id');
            $this->requestApi('POST', "assets/$id/upload", ['file' => new UploadedFile($file, 'video.mp4', test: true)], $t)->assertAccepted();
            $this->artisan('queue:work', ['connection' => 'database', '--queue' => 'media', '--once' => true])->assertExitCode(0);
            $this->requestApi('GET', "assets/$id", [], $t)->assertJsonPath('data.status', 'failed');
            $this->requestApi('GET', "media/$id/content")->assertNotFound();
            $this->assertSame([], Storage::disk('local')->directories('media-tmp'));
            config(['media.max_assets' => 1]);
            $data['request_id'] = (string) Str::uuid();
            $this->requestApi('POST', $path, $data, $t)->assertUnprocessable();
        } finally {
            if (is_file($file)) {
                unlink($file);
            }
        }
    }

    public function test_probe_timeout_can_be_retried_without_changing_the_asset(): void
    {
        Storage::fake('local');
        $token = $this->login();
        [$org,,$profile] = $this->merchant($token);
        $file = sys_get_temp_dir().'/'.Str::uuid().'.png';
        try {
            (new Process(['ffmpeg', '-v', 'error', '-f', 'lavfi', '-i', 'color=s=32x32', '-frames:v', '1', '-threads', '1', '-y', $file]))->mustRun();
            $id = $this->requestApi('POST', "organizations/$org/entries/$profile/media", ['request_id' => (string) Str::uuid(), 'bytes' => filesize($file), 'format' => 'png'], $token)->assertCreated()->json('data.id');
            $this->requestApi('POST', "assets/$id/upload", ['file' => new UploadedFile($file, 'foto.png', test: true)], $token)->assertAccepted();
            config(['media.probe_timeout' => 0.000001]);
            $this->artisan('queue:work', ['connection' => 'database', '--queue' => 'media', '--once' => true])->assertExitCode(0);
            $this->requestApi('GET', "assets/$id", [], $token)->assertJsonPath('data.status', 'failed');
            config(['media.probe_timeout' => 8]);
            $this->requestApi('POST', "assets/$id/retry", [], $token)->assertOk();
            $this->artisan('queue:work', ['connection' => 'database', '--queue' => 'media', '--once' => true])->assertExitCode(0);
            $this->requestApi('GET', "assets/$id", [], $token)->assertJsonPath('data.status', 'ready');
            $this->assertDatabaseCount('media_assets', 1);
        } finally {
            if (is_file($file)) {
                unlink($file);
            }
        }
    }

    public function test_whatsapp_archive_republication_history_and_scoped_analytics(): void
    {
        $token = $this->login();
        [$org,$base,$profile] = $this->merchant($token);
        $path = "$base/$profile";
        $this->requestApi('POST', "$path/draft", ['version' => 1, 'content' => ['whatsapp' => 'nomor tidak valid']], $token)->assertUnprocessable();
        $this->requestApi('POST', "$path/draft", ['version' => 1, 'content' => ['whatsapp' => '08110000000']], $token)->assertOk();
        $this->requestApi('POST', "$path/publish", ['version' => 2], $token)->assertOk();
        $id = $this->requestApi('POST', $base, ['name' => 'Produk DEMO'], $token)->assertCreated()->json('data.id');
        $product = "$base/$id";
        $this->requestApi('POST', "$product/draft", ['version' => 1, 'content' => ['description' => 'Deskripsi', 'availability' => 'tersedia', 'category' => 'kuliner']], $token)->assertOk();
        $this->requestApi('POST', "$product/publish", ['version' => 2], $token)->assertOk();
        $this->requestApi('POST', "businesses/$id/contact/whatsapp")->assertJsonPath('data.url', 'https://wa.me/628110000000');
        $this->requestApi('POST', "$product/archive", ['version' => 3], $token)->assertOk();
        $this->requestApi('GET', "businesses/$id")->assertNotFound();
        $this->requestApi('POST', "$product/publish", ['version' => 4], $token)->assertOk();
        $this->requestApi('GET', $product, [], $token)->assertJsonCount(2, 'history');
        $stats = "moderation/catalog/organizations/$org/analytics";
        $this->requestApi('GET', $stats, [], $token)->assertForbidden();
        $this->requestApi('GET', $stats, [], $this->adminSession())->assertOk()->assertJsonFragment(['action' => 'whatsapp', 'total' => 1]);
        $this->requestApi('POST', "$product/delete", ['version' => 5], $token)->assertOk();
        $this->requestApi('GET', "businesses/$id")->assertNotFound();
        $this->assertSoftDeleted('business_entries', ['id' => $id]);
    }

    public function test_umkm_onboarding_transaction_rejects_invalid_grants_and_rolls_back(): void
    {
        $token = $this->login();
        $this->requestApi('POST', 'umkm/onboarding', [], $token)->assertUnprocessable();
        $this->requestApi('POST', 'umkm/onboarding', $this->profile() + ['role' => 'SUPER_ADMIN'], $token)->assertUnprocessable();
        DB::statement("ALTER TABLE partner_events ADD CONSTRAINT uji_aktivasi_umkm CHECK(action <> 'peran_diaktifkan')");
        $this->requestApi('POST', 'umkm/onboarding', $this->profile(), $token)->assertStatus(500);
        $this->assertDatabaseCount('business_entries', 0);
        $this->assertDatabaseMissing('organizations', ['name' => 'Kedai uji']);
        $this->requestApi('POST', 'auth/select-role', ['role' => 'UMKM'], $token)->assertForbidden();
    }
}
