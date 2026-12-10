<?php

namespace Database\Seeders;

use App\Enums\PriorityLevel;
use App\Models\SlaPolicy;
use Illuminate\Database\Seeder;

class SlaPolicySeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            PriorityLevel::CRITICAL->value => [15, 240],
            PriorityLevel::VERY_HIGH->value => [60, 1440],
            PriorityLevel::HIGH->value => [240, 4320],
            PriorityLevel::MODERATE->value => [1440, 10080],
            PriorityLevel::LOW->value => [4320, 21600],
        ];

        foreach ($defaults as $priority => [$responseMins, $resolutionMins]) {
            SlaPolicy::updateOrCreate(
                [
                    'municipality_id' => null,
                    'department_id' => null,
                    'incident_category_id' => null,
                    'priority_level' => $priority,
                ],
                [
                    'response_minutes' => $responseMins,
                    'resolution_minutes' => $resolutionMins,
                    'working_hours_only' => false,
                    'timezone' => 'UTC',
                    'is_active' => true,
                ]
            );
        }
    }
}
