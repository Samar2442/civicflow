<?php

namespace Database\Seeders;

use App\Models\IncidentCategory;
use Illuminate\Database\Seeder;

class IncidentCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Road damage', 'slug' => 'road-damage', 'code' => 'RDM', 'subcategories' => ['Asphalt crack', 'Cave-in / collapse', 'Shoulder erosion', 'Sidewalk damage'], 'default_sla_hours' => 48, 'duplicate_window_hours' => 168],
            ['name' => 'Potholes', 'slug' => 'potholes', 'code' => 'PTH', 'subcategories' => ['Shallow pothole', 'Deep pothole', 'Clustered potholes'], 'default_sla_hours' => 36, 'duplicate_window_hours' => 120],
            ['name' => 'Broken streetlights', 'slug' => 'broken-streetlights', 'code' => 'BSL', 'subcategories' => ['Bulb out', 'Flickering pole', 'Damaged pole / wiring'], 'default_sla_hours' => 48, 'duplicate_window_hours' => 96],
            ['name' => 'Drainage blockage', 'slug' => 'drainage-blockage', 'code' => 'DRB', 'subcategories' => ['Clogged storm drain', 'Collapsed culvert', 'Sewer overflow'], 'default_sla_hours' => 24, 'duplicate_window_hours' => 72],
            ['name' => 'Water pipeline leakage', 'slug' => 'water-pipeline-leakage', 'code' => 'WPL', 'subcategories' => ['Burst main', 'Slow surface leak', 'Valve chamber leak'], 'default_sla_hours' => 12, 'duplicate_window_hours' => 48],
            ['name' => 'Waterlogging', 'slug' => 'waterlogging', 'code' => 'WLG', 'subcategories' => ['Street flooding', 'Underpass flooding', 'Residential stagnation'], 'default_sla_hours' => 12, 'duplicate_window_hours' => 48],
            ['name' => 'Bridge damage', 'slug' => 'bridge-damage', 'code' => 'BDG', 'subcategories' => ['Deck spalling', 'Guardrail damage', 'Pier / abutment crack'], 'default_sla_hours' => 12, 'duplicate_window_hours' => 168],
            ['name' => 'Damaged public buildings', 'slug' => 'damaged-public-buildings', 'code' => 'DPB', 'subcategories' => ['Roof leak', 'Structural crack', 'Accessibility ramp damage'], 'default_sla_hours' => 72, 'duplicate_window_hours' => 168],
            ['name' => 'Waste accumulation', 'slug' => 'waste-accumulation', 'code' => 'WST', 'subcategories' => ['Overflowing bin', 'Illegal dumping', 'Missed collection'], 'default_sla_hours' => 24, 'duplicate_window_hours' => 48],
            ['name' => 'Damaged public toilets', 'slug' => 'damaged-public-toilets', 'code' => 'DPT', 'subcategories' => ['Plumbing failure', 'Broken fixture', 'Sanitation hazard'], 'default_sla_hours' => 24, 'duplicate_window_hours' => 72],
            ['name' => 'Park and playground damage', 'slug' => 'park-and-playground-damage', 'code' => 'PPD', 'subcategories' => ['Broken play equipment', 'Damaged fencing', 'Fallen tree'], 'default_sla_hours' => 72, 'duplicate_window_hours' => 120],
            ['name' => 'Electrical infrastructure problems', 'slug' => 'electrical-infrastructure-problems', 'code' => 'EIP', 'subcategories' => ['Exposed cable', 'Open junction box', 'Sparking transformer'], 'default_sla_hours' => 6, 'duplicate_window_hours' => 24],
            ['name' => 'Traffic infrastructure problems', 'slug' => 'traffic-infrastructure-problems', 'code' => 'TIP', 'subcategories' => ['Signal outage', 'Downed traffic sign', 'Faded crosswalk'], 'default_sla_hours' => 12, 'duplicate_window_hours' => 48],
            ['name' => 'Other public infrastructure issues', 'slug' => 'other-public-infrastructure-issues', 'code' => 'OTH', 'subcategories' => ['General public hazard', 'Unclassified asset issue'], 'default_sla_hours' => 72, 'duplicate_window_hours' => 72],
        ];

        foreach ($categories as $cat) {
            IncidentCategory::updateOrCreate(
                ['slug' => $cat['slug']],
                array_merge($cat, [
                    'proximity_same_meters' => 20,
                    'proximity_nearby_meters' => 50,
                    'proximity_related_meters' => 100,
                    'is_active' => true,
                ])
            );
        }
    }
}
