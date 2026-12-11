<?php

namespace Database\Seeders\KolkataDemo;

use App\Models\Department;
use App\Models\Municipality;
use App\Models\Ward;
use Illuminate\Database\Seeder;

class KolkataMetropolitanSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        foreach (KolkataMunicipalitiesData::entries() as $entry) {
            $municipality = Municipality::updateOrCreate(
                ['code' => $entry['code']],
                [
                    'name' => $entry['name'],
                    'region' => $entry['region'],
                    'district' => $entry['district'],
                    'local_body_type' => $entry['local_body_type'],
                    'verified_ward_count' => $entry['verified_ward_count'],
                    'center_latitude' => $entry['center_latitude'],
                    'center_longitude' => $entry['center_longitude'],
                    'official_reference' => $entry['official_reference'],
                    'verification_status' => $entry['verification_status'],
                    'dataset_type' => $entry['dataset_type'],
                    'last_verified_at' => $now,
                    'is_active' => true,
                ]
            );

            // Seed 3 representative demo wards per ULB (150 wards across 50 ULBs)
            foreach ([1, 2, 3] as $wNum) {
                Ward::updateOrCreate(
                    ['municipality_id' => $municipality->id, 'code' => "W-{$wNum}"],
                    [
                        'name' => "Ward {$wNum} — {$municipality->code}",
                        'is_active' => true,
                    ]
                );
            }

            // Seed 2 core operational departments per ULB (100 departments across 50 ULBs)
            Department::updateOrCreate(
                ['municipality_id' => $municipality->id, 'code' => 'ROADS'],
                [
                    'name' => 'Roads, Bridges & Lighting',
                    'description' => 'Roadways, footpaths, bridges, and public street lighting.',
                    'is_active' => true,
                ]
            );

            Department::updateOrCreate(
                ['municipality_id' => $municipality->id, 'code' => 'WATER'],
                [
                    'name' => 'Water, Drainage & Sanitation',
                    'description' => 'Water supply pipelines, stormwater drainage, and solid waste.',
                    'is_active' => true,
                ]
            );
        }
    }
}
