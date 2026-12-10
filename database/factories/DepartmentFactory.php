<?php

namespace Database\Factories;

use App\Models\Department;
use App\Models\Municipality;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Department> */
class DepartmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'municipality_id' => Municipality::factory(),
            'name' => fake()->randomElement(['Roads & Bridges', 'Water & Sanitation', 'Street Lighting', 'Stormwater & Drainage']) . ' Dept',
            'code' => strtoupper(fake()->unique()->bothify('DEPT-###')),
            'description' => fake()->sentence(),
            'is_active' => true,
        ];
    }
}
