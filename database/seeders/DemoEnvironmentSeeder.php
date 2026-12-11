<?php

namespace Database\Seeders;

use Database\Seeders\KolkataDemo\KolkataMetropolitanSeeder;
use Database\Seeders\KolkataDemo\KolkataOperationsSeeder;
use Database\Seeders\KolkataDemo\KolkataUsersAndContractorsSeeder;
use Illuminate\Database\Seeder;

class DemoEnvironmentSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            AssetCategorySeeder::class,
            IncidentCategorySeeder::class,
            BudgetCategorySeeder::class,
            SlaPolicySeeder::class,
            KolkataMetropolitanSeeder::class,
            KolkataUsersAndContractorsSeeder::class,
            KolkataOperationsSeeder::class,
        ]);
    }
}
