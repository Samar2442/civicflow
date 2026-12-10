<?php

namespace Tests\Feature;

use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use App\Enums\IncidentStatus;
use App\Enums\RoleSlug;
use App\Enums\WorkOrderStatus;
use App\Models\AnomalyFlag;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetFailurePrediction;
use App\Models\AssetPredictionHistory;
use App\Models\Department;
use App\Models\Incident;
use App\Models\IncidentCategory;
use App\Models\Inspection;
use App\Models\Municipality;
use App\Models\ResourceAllocationRecommendation;
use App\Models\Role;
use App\Models\User;
use App\Models\Ward;
use App\Models\WorkOrder;
use App\Services\PredictiveMaintenanceService;
use Database\Seeders\AssetCategorySeeder;
use Database\Seeders\IncidentCategorySeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Phase8IntelligenceAndE2ETest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(AssetCategorySeeder::class);
        $this->seed(IncidentCategorySeeder::class);
    }

    private function createUser(RoleSlug $roleSlug, ?Municipality $mun = null, ?Department $dept = null): User
    {
        $user = User::factory()->create([
            'municipality_id' => $mun?->id,
            'department_id' => $dept?->id,
            'mfa_enabled' => false,
            'is_active' => true,
        ]);
        $role = Role::where('slug', $roleSlug->value)->firstOrFail();
        $user->roles()->attach($role->id, ['municipality_id' => $mun?->id]);

        return $user;
    }

    public function test_predictive_maintenance_handles_sparse_and_sufficient_history(): void
    {
        $mun = Municipality::create(['name' => 'Metro E', 'code' => 'MTR-E', 'is_active' => true]);
        $dept = Department::create(['municipality_id' => $mun->id, 'name' => 'Water', 'code' => 'WTR', 'is_active' => true]);
        $ward = Ward::create(['municipality_id' => $mun->id, 'name' => 'Ward 1', 'code' => 'W1', 'is_active' => true]);
        $assetCat = AssetCategory::firstOrFail();
        $incCat = IncidentCategory::firstOrFail();
        $citizen = $this->createUser(RoleSlug::CITIZEN, $mun);

        $asset = Asset::create([
            'asset_code' => 'AST-2026-8001',
            'name' => 'Main Water Trunk Valve',
            'category_id' => $assetCat->id,
            'municipality_id' => $mun->id,
            'ward_id' => $ward->id,
            'department_id' => $dept->id,
            'latitude' => 40.715,
            'longitude' => -74.005,
            'location' => DB::raw('ST_SRID(POINT(-74.005, 40.715), 4326)'),
            'condition' => AssetCondition::POOR,
            'operational_status' => AssetStatus::OPERATIONAL,
            'is_public' => true,
        ]);

        $service = app(PredictiveMaintenanceService::class);
        $sparse = $service->evaluateAsset($asset);

        $this->assertEquals('insufficient_data', $sparse->confidence_level);
        $this->assertEquals('Insufficient historical data for reliable prediction.', $sparse->data_sufficiency_note);

        // Add 2 incidents so history is sufficient
        for ($i = 1; $i <= 2; $i++) {
            Incident::create([
                'reference_code' => "CVF-2026-80000{$i}",
                'municipality_id' => $mun->id,
                'ward_id' => $ward->id,
                'department_id' => $dept->id,
                'category_id' => $incCat->id,
                'asset_id' => $asset->id,
                'reporter_id' => $citizen->id,
                'title' => "Valve leak #{$i}",
                'description' => 'Recurring pressure drop.',
                'latitude' => 40.715,
                'longitude' => -74.005,
                'location' => DB::raw('ST_SRID(POINT(-74.005, 40.715), 4326)'),
                'address' => 'Station Rd',
                'status' => IncidentStatus::REOPENED,
            ]);
        }

        $evaluated = $service->evaluateAsset($asset);
        $this->assertNotEquals('insufficient_data', $evaluated->confidence_level);
        $this->assertEquals('worsening', $evaluated->risk_trend);
        $this->assertEquals(2, AssetPredictionHistory::where('asset_id', $asset->id)->count());
    }

    public function test_smart_resource_allocation_requires_authorized_approval(): void
    {
        $mun = Municipality::create(['name' => 'Metro F', 'code' => 'MTR-F', 'is_active' => true]);
        $dept = Department::create(['municipality_id' => $mun->id, 'name' => 'Roads', 'code' => 'RDS', 'is_active' => true]);
        $ward = Ward::create(['municipality_id' => $mun->id, 'name' => 'Ward 1', 'code' => 'W1', 'is_active' => true]);
        $incCat = IncidentCategory::firstOrFail();

        $admin = $this->createUser(RoleSlug::MUNICIPAL_ADMIN, $mun);
        $officer = $this->createUser(RoleSlug::FIELD_OFFICER, $mun, $dept);
        $citizen = $this->createUser(RoleSlug::CITIZEN, $mun);

        $incident = Incident::create([
            'reference_code' => 'CVF-2026-810001',
            'municipality_id' => $mun->id,
            'ward_id' => $ward->id,
            'category_id' => $incCat->id,
            'reporter_id' => $citizen->id,
            'title' => 'Bridge joint crack',
            'description' => 'Expansion joint gap widening.',
            'latitude' => 40.716,
            'longitude' => -74.004,
            'location' => DB::raw('ST_SRID(POINT(-74.004, 40.716), 4326)'),
            'address' => 'River Bridge',
            'status' => IncidentStatus::ACCEPTED,
            'risk_score' => 88.50,
            'priority_level' => 'critical',
        ]);

        $this->actingAs($admin)->post(route('intelligence.allocations.generate'))->assertRedirect();
        $rec = ResourceAllocationRecommendation::firstOrFail();
        $this->assertEquals('pending', $rec->approval_status);
        $this->assertEquals($officer->id, $rec->recommended_officer_id);

        // Citizen cannot approve
        $this->actingAs($citizen)->post(route('intelligence.allocations.decide', $rec), ['decision' => 'approved'])
            ->assertForbidden();

        // Admin approves -> updates department
        $this->actingAs($admin)->post(route('intelligence.allocations.decide', $rec), [
            'decision' => 'approved',
            'decision_reason' => 'Assigned to Roads Dept.',
        ])->assertRedirect();

        $this->assertEquals('approved', $rec->fresh()->approval_status);
        $this->assertEquals($dept->id, $incident->fresh()->department_id);
    }

    public function test_anomaly_detection_flags_cost_overrun_and_auditor_reviews(): void
    {
        $mun = Municipality::create(['name' => 'Metro G', 'code' => 'MTR-G', 'is_active' => true]);
        $dept = Department::create(['municipality_id' => $mun->id, 'name' => 'Power', 'code' => 'PWR', 'is_active' => true]);
        $ward = Ward::create(['municipality_id' => $mun->id, 'name' => 'Ward 1', 'code' => 'W1', 'is_active' => true]);
        $incCat = IncidentCategory::firstOrFail();

        $auditor = $this->createUser(RoleSlug::AUDITOR, $mun);
        $citizen = $this->createUser(RoleSlug::CITIZEN, $mun);

        $incident = Incident::create([
            'reference_code' => 'CVF-2026-820001',
            'municipality_id' => $mun->id,
            'ward_id' => $ward->id,
            'department_id' => $dept->id,
            'category_id' => $incCat->id,
            'reporter_id' => $citizen->id,
            'title' => 'Substation transformer fault',
            'description' => 'Overhead feeder fault.',
            'latitude' => 40.717,
            'longitude' => -74.003,
            'location' => DB::raw('ST_SRID(POINT(-74.003, 40.717), 4326)'),
            'address' => 'Grid Ave',
            'status' => IncidentStatus::IN_PROGRESS,
        ]);

        WorkOrder::create([
            'reference_code' => 'WO-2026-820001',
            'incident_id' => $incident->id,
            'municipality_id' => $mun->id,
            'ward_id' => $ward->id,
            'department_id' => $dept->id,
            'title' => 'Transformer repair',
            'description' => 'Replace feeder coil',
            'status' => WorkOrderStatus::COMPLETED,
            'estimated_cost_cents' => 100000,
            'actual_cost_cents' => 180000,
            'created_by' => $auditor->id,
        ]);

        $this->actingAs($auditor)->post(route('intelligence.anomalies.scan'))->assertRedirect();
        $flag = AnomalyFlag::firstOrFail();
        $this->assertEquals('unusual_expenditure_pattern', $flag->anomaly_type);

        $this->actingAs($auditor)->post(route('intelligence.anomalies.review', $flag), [
            'review_status' => 'confirmed_risk',
            'resolution_notes' => 'Verified 80% cost variance; referred for billing audit.',
        ])->assertRedirect();

        $this->assertEquals('confirmed_risk', $flag->fresh()->review_status);
        $this->assertEquals($auditor->id, $flag->fresh()->assigned_auditor_id);
    }

    public function test_analytics_export_and_gis_layers_enforce_permissions(): void
    {
        $mun = Municipality::create(['name' => 'Metro H', 'code' => 'MTR-H', 'is_active' => true]);
        $auditor = $this->createUser(RoleSlug::AUDITOR, $mun);
        $citizen = $this->createUser(RoleSlug::CITIZEN, $mun);

        $this->actingAs($citizen)->get(route('intelligence.analytics.export.csv'))->assertForbidden();

        $csvRes = $this->actingAs($auditor)->get(route('intelligence.analytics.export.csv'));
        $csvRes->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csvRes->headers->get('Content-Type'));

        $this->actingAs($auditor)->get(route('infrastructure.gis.layers'))
            ->assertOk()
            ->assertJsonStructure(['incidents', 'critical_zones', 'emergency_alerts', 'completed_work_orders']);
    }
}
