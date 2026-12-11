<?php

namespace Tests\Feature;

use App\Enums\RoleSlug;
use App\Models\Asset;
use App\Models\AssetMaintenanceHistory;
use App\Models\Budget;
use App\Models\CommunityVerification;
use App\Models\Contractor;
use App\Models\EmergencyAlert;
use App\Models\Expenditure;
use App\Models\Incident;
use App\Models\IncidentEvidence;
use App\Models\Inspection;
use App\Models\Municipality;
use App\Models\RiskAssessment;
use App\Models\SlaTracking;
use App\Models\User;
use App\Models\WorkOrder;
use Database\Seeders\DemoEnvironmentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KolkataLandingAndDemoTest extends TestCase
{
    use RefreshDatabase;

    public function test_kma_demo_seeder_creates_expected_counts_and_reset_preserves_core_data(): void
    {
        // Create a core non-demo municipality to verify reset-demo preserves it
        $coreMun = Municipality::create([
            'name' => 'Core Test Municipality',
            'code' => 'CORE-01',
            'dataset_type' => 'core',
            'is_active' => true,
        ]);

        $this->seed(DemoEnvironmentSeeder::class);

        $kmaTotal = Municipality::whereIn('dataset_type', ['kma_demo', 'synthetic_placeholder'])->count();
        $verified = Municipality::where('dataset_type', 'kma_demo')->where('verification_status', 'official_verified')->count();
        $synthetic = Municipality::where('dataset_type', 'synthetic_placeholder')->where('verification_status', 'synthetic_demo')->count();

        $this->assertSame(50, $kmaTotal);
        $this->assertSame(42, $verified);
        $this->assertSame(8, $synthetic);

        $citizenCount = User::where('is_demo_data', true)
            ->whereHas('roles', fn ($q) => $q->where('slug', RoleSlug::CITIZEN->value))
            ->count();
        $this->assertSame(250, $citizenCount);

        $this->assertSame(350, Asset::where('is_demo_data', true)->count());
        $this->assertSame(450, Incident::where('is_demo_data', true)->count());
        $this->assertSame(180, Inspection::where('is_demo_data', true)->count());
        $this->assertSame(150, WorkOrder::where('is_demo_data', true)->count());
        $this->assertSame(20, EmergencyAlert::where('is_demo_data', true)->count());
        $this->assertSame(25, Contractor::where('is_demo_data', true)->count());
        $this->assertSame(50, Budget::where('is_demo_data', true)->count());
        $this->assertGreaterThanOrEqual(50, Expenditure::where('is_demo_data', true)->count());
        $this->assertGreaterThanOrEqual(100, AssetMaintenanceHistory::count());
        $this->assertGreaterThanOrEqual(100, IncidentEvidence::count());
        $this->assertGreaterThanOrEqual(80, RiskAssessment::count());
        $this->assertSame(40, CommunityVerification::count());
        $this->assertSame(30, SlaTracking::count());

        // Landing page renders real database-backed stats & Kolkata cinematic storytelling
        $this->get('/')
            ->assertOk()
            ->assertSee('The Future of Kolkata Begins With Better Infrastructure.')
            ->assertSee('Building a Smarter, Safer and More Accountable Kolkata.')
            ->assertSee('A City Built on History. A Future Powered by Intelligence.')
            ->assertSee('howrah-bridge-night.webm')
            ->assertSee('DEMO ENVIRONMENT — SYNTHETIC DATA')
            ->assertSee('Kolkata Municipal Corporation');

        // Public API endpoints return structured JSON without leaking citizen PII
        $this->getJson('/api/public/metropolitan/overview')
            ->assertOk()
            ->assertJsonPath('ulbs_covered', 51)
            ->assertJsonPath('infrastructure_assets', 350)
            ->assertJsonPath('reported_incidents', 450)
            ->assertJsonPath('has_demo_data', true);

        $this->getJson('/api/public/metropolitan/municipalities?district=Howrah')
            ->assertOk()
            ->assertJsonStructure(['data', 'total']);

        $this->getJson('/api/public/metropolitan/infrastructure')
            ->assertOk()
            ->assertJsonStructure(['categories']);

        $this->getJson('/api/public/metropolitan/incidents/statistics?range=30d')
            ->assertOk()
            ->assertJsonPath('range', '30d');

        $this->getJson('/api/public/metropolitan/risk-distribution')
            ->assertOk()
            ->assertJsonStructure(['risk_distribution' => ['critical', 'very_high', 'high', 'moderate', 'low']]);

        $this->getJson('/api/public/metropolitan/emergency-alerts')
            ->assertOk()
            ->assertJsonStructure(['alerts']);

        $this->getJson('/api/public/metropolitan/analytics?range=90d')
            ->assertOk()
            ->assertJsonStructure(['trend', 'risk_distribution', 'department_performance', 'budget_utilization']);

        $gisResponse = $this->getJson('/api/public/metropolitan/gis?district=Kolkata')->assertOk();
        $gisResponse->assertJsonStructure(['municipalities', 'assets', 'incidents', 'alerts']);
        $this->assertStringNotContainsString('@example.test', $gisResponse->getContent());

        // Safe demo reset removes demo data but preserves core municipality
        $this->artisan('civicflow:reset-demo', ['--force' => true])->assertSuccessful();
        $this->assertSame(0, Municipality::whereIn('dataset_type', ['kma_demo', 'synthetic_placeholder'])->count());
        $this->assertDatabaseHas('municipalities', ['id' => $coreMun->id, 'code' => 'CORE-01']);
    }
}
