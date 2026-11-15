<?php

namespace Database\Factories;

use App\Models\Facility;
use Illuminate\Database\Eloquent\Factories\Factory;

class FacilityFactory extends Factory
{
    protected $model = Facility::class;

    public function definition(): array
    {
        return ['slug' => fake()->unique()->slug(2), 'name' => 'Fasilitas pengujian'];
    }
}
