<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Destination;
use App\Models\Facility;
use App\Models\OpeningHour;
use App\Models\Organization;
use App\Models\Province;
use App\Models\Region;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $province = Province::updateOrCreate(['code' => '13'], ['name' => 'Sumatera Barat']);
            foreach (json_decode(file_get_contents(database_path('data/sumatera_barat_regions.json')), true, 512, JSON_THROW_ON_ERROR) as $row) {
                Region::updateOrCreate(['regency_code' => $row['regency_code']], $row + ['province_id' => $province->id]);
            }
            foreach (['WISATAWAN' => 'Wisatawan', 'POKDARWIS' => 'Pokdarwis', 'UMKM' => 'Mitra UMKM', 'GUIDE' => 'Pemandu Wisata', 'CS' => 'Operator CS', 'REGIONAL_ADMIN' => 'Admin Wilayah', 'SUPER_ADMIN' => 'Super Admin', 'AUDITOR' => 'Auditor'] as $code => $name) {
                Role::updateOrCreate(['code' => $code], ['name' => $name]);
            }
            foreach (['alam' => 'Alam', 'budaya' => 'Budaya', 'edukasi' => 'Edukasi'] as $slug => $name) {
                Category::updateOrCreate(['slug' => $slug], ['name' => $name]);
            }
            foreach (['toilet' => 'Toilet', 'tempat-istirahat' => 'Tempat istirahat', 'jalur-pejalan' => 'Jalur pejalan'] as $slug => $name) {
                Facility::updateOrCreate(['slug' => $slug], ['name' => $name]);
            }
            // Never insert fictional destination content into a production database.
            if (! app()->environment(['local', 'testing'])) {
                return;
            }
            foreach ([['1371', 'Taman Imajinasi', 'alam', 'OPEN', 'PUBLISHED'], ['1307', 'Ruang Cerita', 'budaya', 'TEMPORARILY_CLOSED', 'PUBLISHED'], ['1375', 'Kebun Pengetahuan', 'edukasi', 'UNDER_MAINTENANCE', 'PUBLISHED'], ['1312', 'Rancangan Rahasia', 'alam', 'OPEN', 'DRAFT'], ['1372', 'Usulan Belum Ditinjau', 'budaya', 'OPEN', 'DRAFT']] as [$code,$title,$category,$status,$publication]) {
                $region = Region::where('regency_code', $code)->firstOrFail();
                $organization = Organization::firstOrCreate(['code' => 'demo-pokdarwis-'.$code], ['type' => 'POKDARWIS', 'name' => '[DEMO] Kelompok Contoh '.$code, 'region_id' => $region->id, 'verification_status' => 'APPROVED', 'is_demo' => true]);
                $destination = Destination::firstOrCreate(['slug' => 'demo-'.str($title)->slug()], [
                    'organization_id' => $organization->id, 'region_id' => $region->id, 'category_id' => Category::where('slug', $category)->value('id'),
                    'name' => '[DEMO] '.$title, 'summary' => '[DEMO] Data fiktif untuk pengujian aplikasi.',
                    'description' => '[DEMO] Destinasi ini sepenuhnya fiktif, bukan tempat wisata nyata. Informasi ini hanya untuk demonstrasi Rancak Trip.',
                    'address' => '[DEMO] Alamat contoh; bukan petunjuk perjalanan nyata.',
                    'latitude' => null, 'longitude' => null, 'google_maps_url' => null, 'maps_approval_status' => null,
                    'operation_status' => $status, 'status_reason' => $status === 'OPEN' ? null : '[DEMO] Penataan fasilitas contoh.',
                    'estimated_reopen_at' => null, 'status_updated_at' => '2026-11-16 00:00:00+00',
                    'status_updated_by_role' => 'POKDARWIS', 'publication_status' => $publication, 'is_demo' => true,
                ]);
                if (! $destination->wasRecentlyCreated) {
                    continue;
                }
                $destination->facilities()->sync(Facility::pluck('id')->all());
                foreach (range(1, 7) as $weekday) {
                    OpeningHour::updateOrCreate(['destination_id' => $destination->id, 'weekday' => $weekday], ['opens_at' => '08:00', 'closes_at' => '16:00', 'is_closed' => false]);
                }
                if ($publication === 'PUBLISHED' && Schema::hasColumn('destinations', 'published_version')) {
                    $snapshot = $destination->fresh()->toArray() + ['facility_ids' => $destination->facilities()->pluck('facilities.id')->all(), 'opening_hours' => $destination->openingHours()->get()->toArray()];
                    DB::table('destination_revisions')->insert(['destination_id' => $destination->id, 'source_status' => 'PUBLISHED', 'version' => 1, 'content' => json_encode($snapshot, JSON_THROW_ON_ERROR)]);
                    $destination->update(['published_version' => 1]);
                }
            }
        });
    }
}
