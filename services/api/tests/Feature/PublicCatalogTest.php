<?php

namespace Tests\Feature;

use App\Models\Destination;
use App\Models\Region;
use App\Models\Role;
use App\Models\User;
use App\Support\MediaGallery;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class PublicCatalogTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_health_checks_real_postgresql(): void
    {
        $this->assertSame('pgsql', DB::connection()->getDriverName());
        $this->getJson('/api/v1/health')->assertOk()->assertJsonPath('data.database', 'ok');
    }

    public function test_korelasi_dibuat_server_dan_berbeda_per_permintaan(): void
    {
        $first = $this->withHeader('X-Request-ID', 'uji')->getJson('/api/v1/health')->assertOk()->headers->get('X-Request-ID');
        $this->assertTrue(Str::isUuid($first));
        $second = $this->getJson('/api/v1/health')->assertOk()->headers->get('X-Request-ID');
        $this->assertNotSame($first, $second);
    }

    public function test_galeri_kosong_tanpa_kueri_media(): void
    {
        DB::enableQueryLog();
        DB::flushQueryLog();
        try {
            $this->assertSame([], MediaGallery::publicItems([]));
            $this->assertSame([], DB::getQueryLog());
        } finally {
            DB::disableQueryLog();
        }
    }

    public function test_health_failure_is_actionable_without_connection_details(): void
    {
        DB::shouldReceive('select')->once()->with('SELECT 1')->andThrow(new \RuntimeException('private connection string'));
        $response = $this->getJson('/api/v1/health')->assertStatus(503)->assertJsonPath('code', 'SERVICE_UNAVAILABLE');
        $this->assertStringNotContainsString('private connection', $response->getContent());
    }

    public function test_all_sumbar_regions_and_master_data_are_available(): void
    {
        $this->getJson('/api/v1/regions')->assertOk()->assertJsonCount(19, 'data')->assertJsonPath('data.0.province_code', '13');
        $this->assertSame(12, Region::where('type', 'REGENCY')->count());
        $this->assertSame(7, Region::where('type', 'CITY')->count());
        $this->getJson('/api/v1/categories')->assertOk()->assertJsonCount(3, 'data');
        $this->getJson('/api/v1/facilities')->assertOk()->assertJsonCount(3, 'data');
    }

    public function test_public_catalog_only_lists_published_demo_content(): void
    {
        $response = $this->getJson('/api/v1/destinations')->assertOk()->assertJsonCount(3, 'data')->assertJsonPath('meta.total', 3);
        foreach ($response->json('data') as $row) {
            $this->assertSame('PUBLISHED', $row['publication_status']);
            $this->assertTrue($row['is_demo']);
            $this->assertStringStartsWith('[DEMO]', $row['name']);
            $this->assertArrayNotHasKey('organization_id', $row);
            $this->assertArrayNotHasKey('google_maps_url', $row);
        }
    }

    public function test_detail_includes_manual_status_hours_facilities_and_no_unapproved_media(): void
    {
        $d = Destination::where('operation_status', 'TEMPORARILY_CLOSED')->firstOrFail();
        $this->getJson('/api/v1/destinations/'.$d->id)->assertOk()->assertJsonPath('data.status_source', 'MANUAL_BY_MANAGER')
            ->assertJsonPath('data.status_reason', '[DEMO] Penataan fasilitas contoh.')
            ->assertJsonPath('data.google_maps_url', null)->assertJsonPath('data.media', [])
            ->assertJsonCount(7, 'data.opening_hours')->assertJsonCount(3, 'data.facilities');
    }

    public function test_nonpublic_and_missing_details_are_indistinguishable(): void
    {
        foreach (['DRAFT', 'PENDING_REVIEW', 'REJECTED', 'ARCHIVED'] as $status) {
            $d = Destination::where('slug', 'demo-taman-imajinasi')->firstOrFail()->replicate();
            $d->forceFill(['slug' => 'uji-visibilitas-'.strtolower($status), 'publication_status' => $status])->save();
            $this->getJson('/api/v1/destinations/'.$d->id)->assertNotFound()->assertJsonPath('code', 'NOT_FOUND');
        }
        foreach (['99999999', 'not-an-id', '9999999999999999999999999999'] as $id) {
            $this->get('/api/v1/destinations/'.$id)->assertNotFound()->assertJsonPath('code', 'NOT_FOUND');
        }
    }

    public function test_search_region_category_status_filters_work_together(): void
    {
        $d = Destination::where('slug', 'demo-taman-imajinasi')->firstOrFail();
        $query = http_build_query(['search' => 'imAJinasi', 'region_id' => $d->region_id, 'category' => 'alam', 'status' => 'OPEN']);
        $this->getJson('/api/v1/destinations?'.$query)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $d->id);
        $this->getJson('/api/v1/destinations?search=tidak-ada')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_search_wildcards_and_sql_are_literal(): void
    {
        foreach (['%', '_', "' OR 1=1 --", '\\'] as $term) {
            $this->getJson('/api/v1/destinations?'.http_build_query(['search' => $term]))->assertOk()->assertJsonCount(0, 'data');
        }
    }

    public function test_pagination_is_bounded_stable_and_preserves_filters(): void
    {
        $response = $this->getJson('/api/v1/destinations?per_page=1&page=1&search=DEMO')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('meta.total', 3);
        $next = $this->getJson('/api/v1/destinations?per_page=1&page=2&search=DEMO')->assertOk()->assertJsonCount(1, 'data');
        $this->assertNotSame($response->json('data.0.id'), $next->json('data.0.id'));
        $this->assertStringContainsString('search=DEMO', $response->json('links.next'));
        $this->getJson('/api/v1/destinations?page=1000')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_bad_filters_always_return_json_validation_errors(): void
    {
        foreach (['per_page=51', 'per_page=0', 'page=-1', 'region_id=999999', 'region_id[]=1', 'category=nonexistent', 'status=live', 'search[]=abc', 'search='.str_repeat('a', 121)] as $query) {
            $this->get('/api/v1/destinations?'.$query)->assertUnprocessable()->assertJsonPath('code', 'VALIDATION_ERROR')->assertJsonStructure(['message', 'errors', 'code']);
        }
    }

    public function test_maps_need_approval_and_pass_allowlist_even_in_published_record(): void
    {
        $d = Destination::published()->firstOrFail();
        $d->update(['google_maps_url' => 'https://www.google.com/maps?q=demo', 'maps_approval_status' => 'PENDING_REVIEW']);
        $this->getJson('/api/v1/destinations/'.$d->id)->assertJsonPath('data.google_maps_url', null);
        $d->update(['maps_approval_status' => 'APPROVED']);
        $this->getJson('/api/v1/destinations/'.$d->id)->assertJsonPath('data.google_maps_url', 'https://www.google.com/maps?q=demo');
        $d->update(['google_maps_url' => 'https://evilgoogle.com/maps']);
        $this->getJson('/api/v1/destinations/'.$d->id)->assertJsonPath('data.google_maps_url', null);
    }

    public function test_seed_is_repeatable_and_does_not_create_credentials(): void
    {
        $before = Destination::count();
        $this->seed(DatabaseSeeder::class);
        $this->assertSame($before, Destination::count());
        $this->assertSame(19, Region::count());
        $this->assertSame(0, User::count());
        $this->assertSame(['POKDARWIS', 'SUPER_ADMIN', 'UMKM', 'WISATAWAN'], Role::orderBy('code')->pluck('code')->all());
    }

    public function test_database_enforces_reason_for_nonopen_status(): void
    {
        $destination = Destination::where('slug', 'demo-taman-imajinasi')->firstOrFail();
        $this->expectException(QueryException::class);
        $this->expectExceptionCode('23514');
        $destination->update(['operation_status' => 'UNDER_MAINTENANCE', 'status_reason' => '   ']);
    }

    public function test_catalog_exposes_no_write_endpoints(): void
    {
        $this->postJson('/api/v1/destinations', ['publication_status' => 'PUBLISHED', 'role' => 'SUPER_ADMIN'])->assertStatus(405)->assertJsonPath('code', 'METHOD_NOT_ALLOWED');
        $this->deleteJson('/api/v1/destinations/1')->assertStatus(405);
        $this->patchJson('/api/v1/destinations/1', ['name' => 'overwrite'])->assertStatus(405);
    }
}
