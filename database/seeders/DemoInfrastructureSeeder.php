<?php

namespace Database\Seeders;

use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\Department;
use App\Models\Municipality;
use App\Models\User;
use App\Models\Ward;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Demo infrastructure seed data for local development/testing ONLY.
 */
class DemoInfrastructureSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }

        $metro = Municipality::where('code', 'METRO-01')->first();
        if (! $metro) {
            return;
        }

        $ward1 = Ward::where('municipality_id', $metro->id)->where('code', 'W-01')->first();
        $ward2 = Ward::where('municipality_id', $metro->id)->where('code', 'W-02')->first();
        $roadsDept = Department::where('municipality_id', $metro->id)->where('code', 'ROADS')->first();
        $waterDept = Department::where('municipality_id', $metro->id)->where('code', 'WATER')->first();
        $admin = User::where('email', 'admin@metro.civicflow.local')->first();

        if (! $ward1 || ! $ward2 || ! $roadsDept || ! $waterDept) {
            return;
        }

        $categories = AssetCategory::pluck('id', 'slug');

        $demoAssets = [
            [
                'asset_code' => 'METRO-01-RDS-0001',
                'ward_id' => $ward1->id,
                'department_id' => $roadsDept->id,
                'category_id' => $categories['roads-and-streets'],
                'name' => 'Main Avenue Arterial Corridor (Demo)',
                'address' => '100 Main Ave',
                'latitude' => 40.7128000,
                'longitude' => -74.0060000,
                'condition' => AssetCondition::GOOD,
                'operational_status' => AssetStatus::OPERATIONAL,
                'estimated_replacement_cost' => 450000.00,
            ],
            [
                'asset_code' => 'METRO-01-BRG-0002',
                'ward_id' => $ward2->id,
                'department_id' => $roadsDept->id,
                'category_id' => $categories['bridges-and-culverts'],
                'name' => 'Riverside North Steel Bridge (Demo)',
                'address' => 'Riverside Crossing',
                'latitude' => 40.7214000,
                'longitude' => -73.9985000,
                'condition' => AssetCondition::POOR,
                'operational_status' => AssetStatus::UNDER_MAINTENANCE,
                'estimated_replacement_cost' => 1250000.00,
            ],
            [
                'asset_code' => 'METRO-01-WTR-0003',
                'ward_id' => $ward1->id,
                'department_id' => $waterDept->id,
                'category_id' => $categories['public-water-pipelines'],
                'name' => 'Downtown Trunk Water Main 24-inch (Demo)',
                'address' => '250 Civic Plaza',
                'latitude' => 40.7155000,
                'longitude' => -74.0021000,
                'condition' => AssetCondition::CRITICAL,
                'operational_status' => AssetStatus::OPERATIONAL,
                'estimated_replacement_cost' => 320000.00,
            ],
            [
                'asset_code' => 'METRO-01-TRF-0004',
                'ward_id' => $ward1->id,
                'department_id' => $roadsDept->id,
                'category_id' => $categories['traffic-infrastructure'],
                'name' => 'Civic Plaza Smart Signal Junction (Demo)',
                'address' => 'Main Ave & 3rd St',
                'latitude' => 40.7141000,
                'longitude' => -74.0042000,
                'condition' => AssetCondition::EXCELLENT,
                'operational_status' => AssetStatus::OPERATIONAL,
                'estimated_replacement_cost' => 85000.00,
            ],
        ];

        foreach ($demoAssets as $data) {
            Asset::updateOrCreate(
                ['asset_code' => $data['asset_code']],
                array_merge($data, [
                    'municipality_id' => $metro->id,
                    'created_by' => $admin?->id,
                    'location' => DB::raw(sprintf('ST_SRID(POINT(%.7F, %.7F), 4326)', $data['longitude'], $data['latitude'])),
                    'installation_date' => '2019-06-15',
                    'ownership_type' => 'municipal',
                    'owner_name' => $metro->name,
                    'is_public' => true,
                ])
            );
        }
    }
}
