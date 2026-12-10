<?php

namespace Database\Factories;

use App\Models\AssetCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<AssetCategory> */
class AssetCategoryFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'name' => ucwords($name),
            'slug' => Str::slug($name),
            'code' => strtoupper(fake()->unique()->lexify('CAT-???')),
            'icon' => 'bi-building',
            'marker_color' => '#0d6efd',
            'default_sla_hours' => 72,
            'description' => fake()->sentence(),
            'is_active' => true,
        ];
    }
}
