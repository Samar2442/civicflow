<?php

namespace Database\Factories;

use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\Department;
use App\Models\Municipality;
use App\Models\Ward;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\DB;

/** @extends Factory<Asset> */
class AssetFactory extends Factory
{
    public function definition(): array
    {
        $lat = fake()->latitude(40.68, 40.78);
        $lng = fake()->longitude(-74.02, -73.92);

        return [
            'asset_code' => 'AST-' . strtoupper(fake()->unique()->bothify('????-####')),
            'municipality_id' => Municipality::factory(),
            'ward_id' => Ward::factory(),
            'department_id' => Department::factory(),
            'category_id' => AssetCategory::factory(),
            'name' => fake()->streetName() . ' Infrastructure',
            'description' => fake()->sentence(),
            'address' => fake()->streetAddress(),
            'latitude' => $lat,
            'longitude' => $lng,
            'location' => DB::raw(sprintf('ST_SRID(POINT(%.7F, %.7F), 4326)', $lng, $lat)),
            'installation_date' => fake()->dateTimeBetween('-15 years', '-1 year')->format('Y-m-d'),
            'ownership_type' => 'municipal',
            'owner_name' => 'Municipal Public Works',
            'condition' => AssetCondition::GOOD,
            'operational_status' => AssetStatus::OPERATIONAL,
            'estimated_replacement_cost' => fake()->randomFloat(2, 5000, 250000),
            'is_public' => true,
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (Asset $asset): void {
            $asset->location = DB::raw(sprintf(
                'ST_SRID(POINT(%.7F, %.7F), 4326)',
                (float) $asset->longitude,
                (float) $asset->latitude
            ));
        });
    }
}
