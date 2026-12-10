<?php

namespace Database\Seeders;

use App\Models\AssetCategory;
use Illuminate\Database\Seeder;

class AssetCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Roads and streets', 'slug' => 'roads-and-streets', 'code' => 'RDS', 'icon' => 'bi-signpost-split', 'marker_color' => '#334155', 'default_sla_hours' => 48],
            ['name' => 'Bridges and culverts', 'slug' => 'bridges-and-culverts', 'code' => 'BRG', 'icon' => 'bi-bricks', 'marker_color' => '#7c3aed', 'default_sla_hours' => 24],
            ['name' => 'Streetlights', 'slug' => 'streetlights', 'code' => 'STL', 'icon' => 'bi-lightbulb', 'marker_color' => '#eab308', 'default_sla_hours' => 48],
            ['name' => 'Drainage systems', 'slug' => 'drainage-systems', 'code' => 'DRN', 'icon' => 'bi-water', 'marker_color' => '#0284c7', 'default_sla_hours' => 36],
            ['name' => 'Public water pipelines', 'slug' => 'public-water-pipelines', 'code' => 'WTR', 'icon' => 'bi-droplet', 'marker_color' => '#0ea5e9', 'default_sla_hours' => 12],
            ['name' => 'Public buildings', 'slug' => 'public-buildings', 'code' => 'BLD', 'icon' => 'bi-building', 'marker_color' => '#475569', 'default_sla_hours' => 72],
            ['name' => 'Parks and playgrounds', 'slug' => 'parks-and-playgrounds', 'code' => 'PRK', 'icon' => 'bi-tree', 'marker_color' => '#16a34a', 'default_sla_hours' => 96],
            ['name' => 'Public toilets', 'slug' => 'public-toilets', 'code' => 'TLT', 'icon' => 'bi-house-door', 'marker_color' => '#0d9488', 'default_sla_hours' => 24],
            ['name' => 'Waste-management facilities', 'slug' => 'waste-management-facilities', 'code' => 'WST', 'icon' => 'bi-recycle', 'marker_color' => '#65a30d', 'default_sla_hours' => 24],
            ['name' => 'Traffic infrastructure', 'slug' => 'traffic-infrastructure', 'code' => 'TRF', 'icon' => 'bi-stoplights', 'marker_color' => '#dc2626', 'default_sla_hours' => 12],
            ['name' => 'Public electrical infrastructure', 'slug' => 'public-electrical-infrastructure', 'code' => 'ELC', 'icon' => 'bi-lightning-charge', 'marker_color' => '#f59e0b', 'default_sla_hours' => 12],
            ['name' => 'Other municipal infrastructure', 'slug' => 'other-municipal-infrastructure', 'code' => 'OTH', 'icon' => 'bi-geo-alt', 'marker_color' => '#64748b', 'default_sla_hours' => 72],
        ];

        foreach ($categories as $cat) {
            AssetCategory::updateOrCreate(
                ['slug' => $cat['slug']],
                array_merge($cat, ['is_active' => true])
            );
        }
    }
}
