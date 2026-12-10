<?php

namespace Database\Factories;

use App\Models\Municipality;
use App\Models\Ward;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Ward> */
class WardFactory extends Factory
{
    public function definition(): array
    {
        return [
            'municipality_id' => Municipality::factory(),
            'name' => 'Ward ' . fake()->numberBetween(1, 50),
            'code' => strtoupper(fake()->unique()->bothify('W-###')),
            'is_active' => true,
        ];
    }
}
