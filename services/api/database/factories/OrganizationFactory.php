<?php

namespace Database\Factories;

use App\Models\Organization;
use App\Models\Region;
use Illuminate\Database\Eloquent\Factories\Factory;

class OrganizationFactory extends Factory
{
    protected $model = Organization::class;

    public function definition(): array
    {
        return ['code' => fake()->unique()->uuid(), 'region_id' => Region::factory(), 'name' => '[DEMO] Organisasi pengujian', 'type' => 'POKDARWIS', 'verification_status' => 'APPROVED', 'is_demo' => true];
    }
}
