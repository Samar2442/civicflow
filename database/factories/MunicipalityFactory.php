<?php

namespace Database\Factories;

use App\Models\Municipality;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Municipality> */
class MunicipalityFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->city() . ' Municipality',
            'code' => strtoupper(fake()->unique()->lexify('MUN-???')),
            'region' => fake()->state(),
            'is_active' => true,
        ];
    }
}
