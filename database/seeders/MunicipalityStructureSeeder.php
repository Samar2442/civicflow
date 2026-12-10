<?php

namespace Database\Seeders;

use App\Enums\RoleSlug;
use App\Models\Department;
use App\Models\Municipality;
use App\Models\Role;
use App\Models\User;
use App\Models\Ward;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class MunicipalityStructureSeeder extends Seeder
{
    public function run(): void
    {
        $metro = Municipality::updateOrCreate(
            ['code' => 'METRO-01'],
            [
                'name' => 'Metro Central Municipality',
                'region' => 'Central District',
                'is_active' => true,
            ]
        );

        Ward::updateOrCreate(
            ['municipality_id' => $metro->id, 'code' => 'W-01'],
            ['name' => 'Ward 1 - Downtown Core', 'is_active' => true]
        );
        Ward::updateOrCreate(
            ['municipality_id' => $metro->id, 'code' => 'W-02'],
            ['name' => 'Ward 2 - Riverside North', 'is_active' => true]
        );

        $roadsDept = Department::updateOrCreate(
            ['municipality_id' => $metro->id, 'code' => 'ROADS'],
            [
                'name' => 'Roads & Bridges',
                'description' => 'Roadways, sidewalks, bridges, and traffic signage.',
                'is_active' => true,
            ]
        );

        Department::updateOrCreate(
            ['municipality_id' => $metro->id, 'code' => 'WATER'],
            [
                'name' => 'Water & Sanitation',
                'description' => 'Water mains, stormwater drains, and sewage.',
                'is_active' => true,
            ]
        );

        $roles = Role::pluck('id', 'slug');

        $demoUsers = [
            [
                'email' => 'superadmin@civicflow.local',
                'name' => 'Platform Super Admin',
                'role' => RoleSlug::SUPER_ADMIN->value,
                'municipality_id' => null,
                'department_id' => null,
            ],
            [
                'email' => 'admin@metro.civicflow.local',
                'name' => 'Metro Municipal Admin',
                'role' => RoleSlug::MUNICIPAL_ADMIN->value,
                'municipality_id' => $metro->id,
                'department_id' => null,
            ],
            [
                'email' => 'roads.head@metro.civicflow.local',
                'name' => 'Roads Department Head',
                'role' => RoleSlug::DEPARTMENT_HEAD->value,
                'municipality_id' => $metro->id,
                'department_id' => $roadsDept->id,
            ],
            [
                'email' => 'officer@metro.civicflow.local',
                'name' => 'Field Officer One',
                'role' => RoleSlug::FIELD_OFFICER->value,
                'municipality_id' => $metro->id,
                'department_id' => $roadsDept->id,
            ],
            [
                'email' => 'contractor@civicflow.local',
                'name' => 'Apex Civil Contractors',
                'role' => RoleSlug::CONTRACTOR->value,
                'municipality_id' => $metro->id,
                'department_id' => null,
            ],
            [
                'email' => 'citizen@civicflow.local',
                'name' => 'Jane Citizen',
                'role' => RoleSlug::CITIZEN->value,
                'municipality_id' => $metro->id,
                'department_id' => null,
            ],
            [
                'email' => 'auditor@metro.civicflow.local',
                'name' => 'Independent Municipal Auditor',
                'role' => RoleSlug::AUDITOR->value,
                'municipality_id' => $metro->id,
                'department_id' => null,
            ],
        ];

        foreach ($demoUsers as $spec) {
            $user = User::updateOrCreate(
                ['email' => $spec['email']],
                [
                    'name' => $spec['name'],
                    'password' => Hash::make('CivicFlow!2026'),
                    'municipality_id' => $spec['municipality_id'],
                    'department_id' => $spec['department_id'],
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );

            $user->roles()->syncWithoutDetaching([
                $roles[$spec['role']] => ['municipality_id' => $spec['municipality_id']],
            ]);

            if ($spec['role'] === RoleSlug::DEPARTMENT_HEAD->value) {
                $roadsDept->update(['head_user_id' => $user->id]);
            }
        }
    }
}
