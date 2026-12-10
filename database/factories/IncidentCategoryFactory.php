<?php

namespace Database\Factories;

use App\Models\IncidentCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<IncidentCategory> */
class IncidentCategoryFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'name' => ucwords($name),
            'slug' => Str::slug($name),
            'code' => strtoupper(fake()->unique()->lexify('INC-???')),
            'subcategories' => ['General', 'Urgent'],
            'default_sla_hours' => 48,
            'proximity_same_meters' => 20,
            'proximity_nearby_meters' => 50,
            'proximity_related_meters' => 100,
            'duplicate_window_hours' => 72,
            'is_active' => true,
        ];
    }
}
