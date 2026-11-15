<?php

namespace Database\Factories;

use App\Models\Province;
use App\Models\Region;
use Illuminate\Database\Eloquent\Factories\Factory;

class RegionFactory extends Factory
{
    protected $model = Region::class;

    public function definition(): array
    {
        return ['province_id' => Province::factory(), 'regency_code' => fake()->unique()->numerify('####'), 'name' => 'Wilayah pengujian', 'type' => 'REGENCY'];
    }
}
