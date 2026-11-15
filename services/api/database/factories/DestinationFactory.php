<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Destination;
use App\Models\Organization;
use App\Models\Region;
use Illuminate\Database\Eloquent\Factories\Factory;

class DestinationFactory extends Factory
{
    protected $model = Destination::class;

    public function definition(): array
    {
        return ['organization_id' => Organization::factory(), 'region_id' => Region::factory(), 'category_id' => Category::factory(), 'name' => '[DEMO] '.fake()->words(3, true), 'slug' => fake()->unique()->slug(3), 'summary' => '[DEMO] Ringkasan pengujian', 'description' => '[DEMO] Deskripsi pengujian', 'address' => '[DEMO] Alamat contoh', 'operation_status' => 'OPEN', 'publication_status' => 'DRAFT', 'is_demo' => true, 'status_updated_at' => now(), 'status_updated_by_role' => 'POKDARWIS'];
    }
}
