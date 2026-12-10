<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            MunicipalityStructureSeeder::class,
            AssetCategorySeeder::class,
            IncidentCategorySeeder::class,
            BudgetCategorySeeder::class,
            SlaPolicySeeder::class,
            DemoInfrastructureSeeder::class,
        ]);
    }
}
