<?php

namespace Database\Factories;

use App\Enums\IncidentStatus;
use App\Enums\PriorityLevel;
use App\Models\Incident;
use App\Models\IncidentCategory;
use App\Models\Municipality;
use App\Models\User;
use App\Models\Ward;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\DB;

/** @extends Factory<Incident> */
class IncidentFactory extends Factory
{
    public function definition(): array
    {
        $lat = fake()->latitude(40.70, 40.74);
        $lng = fake()->longitude(-74.02, -73.98);

        return [
            'reference_code' => 'CVF-' . now()->year . '-' . str_pad((string) fake()->unique()->numberBetween(1, 999999), 6, '0', STR_PAD_LEFT),
            'municipality_id' => Municipality::factory(),
            'ward_id' => Ward::factory(),
            'category_id' => IncidentCategory::factory(),
            'reporter_id' => User::factory(),
            'title' => fake()->sentence(5),
            'description' => fake()->paragraph(),
            'status' => IncidentStatus::SUBMITTED,
            'priority_level' => PriorityLevel::MODERATE,
            'latitude' => $lat,
            'longitude' => $lng,
            'location' => DB::raw(sprintf('ST_SRID(POINT(%.7F, %.7F), 4326)', $lng, $lat)),
            'address' => fake()->streetAddress(),
            'consent_accepted' => true,
            'submitted_at' => now(),
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (Incident $incident): void {
            $incident->location = DB::raw(sprintf(
                'ST_SRID(POINT(%.7F, %.7F), 4326)',
                (float) $incident->longitude,
                (float) $incident->latitude
            ));
        });
    }
}
