<?php

namespace Database\Seeders;

use App\Models\BudgetCategory;
use Illuminate\Database\Seeder;

class BudgetCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Road maintenance', 'slug' => 'road-maintenance', 'code' => 'ROAD'],
            ['name' => 'Drainage', 'slug' => 'drainage', 'code' => 'DRN'],
            ['name' => 'Street lighting', 'slug' => 'street-lighting', 'code' => 'LGHT'],
            ['name' => 'Water infrastructure', 'slug' => 'water-infrastructure', 'code' => 'WATR'],
            ['name' => 'Public buildings', 'slug' => 'public-buildings', 'code' => 'BLDG'],
            ['name' => 'Waste management', 'slug' => 'waste-management', 'code' => 'WSTE'],
            ['name' => 'Emergency repair', 'slug' => 'emergency-repair', 'code' => 'EMRG'],
            ['name' => 'General infrastructure maintenance', 'slug' => 'general-infrastructure-maintenance', 'code' => 'GEN'],
        ];

        foreach ($categories as $cat) {
            BudgetCategory::updateOrCreate(['slug' => $cat['slug']], array_merge($cat, ['is_active' => true]));
        }
    }
}
