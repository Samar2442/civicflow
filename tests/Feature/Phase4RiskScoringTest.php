<?php

namespace Tests\Feature;

use App\Enums\AssetCondition;
use App\Enums\PriorityLevel;
use App\Enums\RoleSlug;
use App\Jobs\ProcessIncidentIntelligenceJob;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\Department;
use App\Models\Incident;
use App\Models\IncidentCategory;
use App\Models\Municipality;
use App\Models\Role;
use App\Models\User;
use App\Models\Ward;
use App\Services\RiskScoringService;
use Database\Seeders\AssetCategorySeeder;
use Database\Seeders\IncidentCategorySeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase4RiskScoringTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(AssetCategorySeeder::class);
        $this->seed(IncidentCategorySeeder::class);
    }

    private function createUser(RoleSlug $roleSlug, Municipality $municipality): User
    {
        $user = User::factory()->create([
            'municipality_id' => $municipality->id,
            'is_active' => true,
        ]);

        $role = Role::where('slug', $roleSlug->value)->firstOrFail();
        $user->roles()->attach($role->id, ['municipality_id' => $municipality->id]);

        return $user;
    }

    public function test_explainable_risk_scoring_handles_missing_data_and_preserves_history(): void
    {
        $mun = Municipality::factory()->create();
        $ward = Ward::factory()->create(['municipality_id' => $mun->id]);
        $dept = Department::factory()->create(['municipality_id' => $mun->id]);
        $citizen = $this->createUser(RoleSlug::CITIZEN, $mun);
        $admin = $this->createUser(RoleSlug::MUNICIPAL_ADMIN, $mun);

        $elecCat = IncidentCategory::where('slug', 'electrical-infrastructure-problems')->firstOrFail();

        // Incident with missing asset_id and empty address -> explicit missing_data_warnings
        $incident = Incident::factory()->create([
            'municipality_id' => $mun->id,
            'ward_id' => $ward->id,
            'category_id' => $elecCat->id,
            'reporter_id' => $citizen->id,
            'title' => 'Exposed sparking live wire',
            'description' => 'Urgent sparking electrical cable near school gate.',
            'address' => null,
            'asset_id' => null,
            'observed_at' => null,
        ]);

        $riskService = app(RiskScoringService::class);
        $first = $riskService->evaluate($incident, 'incident_submitted', $admin);

        $this->assertCount(6, $first->factors);
        $this->assertNotEmpty($first->missing_data_warnings);
        $this->assertGreaterThan(50.0, (float) $first->final_score);

        // Link critical asset and recalculate -> score increases & history preserved
        $asset = Asset::factory()->create([
            'municipality_id' => $mun->id,
            'ward_id' => $ward->id,
            'department_id' => $dept->id,
            'category_id' => AssetCategory::firstOrFail()->id,
            'condition' => AssetCondition::CRITICAL,
        ]);
        $incident->update(['asset_id' => $asset->id]);

        $second = $riskService->evaluate($incident, 'asset_linked', $admin);

        $this->assertGreaterThan((float) $first->final_score, (float) $second->final_score);
        $this->assertDatabaseCount('risk_score_history', 2);

        // Explainability UI renders
        $this->actingAs($admin)->withSession(['mfa_verified' => true])
            ->get(route('staff.risk.show', $incident))
            ->assertOk()
            ->assertSee('Safety Impact')
            ->assertSee('Reassessment History');
    }

    public function test_risk_configuration_authorization_and_weight_validation(): void
    {
        $munA = Municipality::factory()->create();
        $munB = Municipality::factory()->create();
        $wardA = Ward::factory()->create(['municipality_id' => $munA->id]);
        $citizenA = $this->createUser(RoleSlug::CITIZEN, $munA);
        $auditorA = $this->createUser(RoleSlug::AUDITOR, $munA);
        $adminA = $this->createUser(RoleSlug::MUNICIPAL_ADMIN, $munA);
        $adminB = $this->createUser(RoleSlug::MUNICIPAL_ADMIN, $munB);

        $incidentA = Incident::factory()->create([
            'municipality_id' => $munA->id,
            'ward_id' => $wardA->id,
            'category_id' => IncidentCategory::firstOrFail()->id,
            'reporter_id' => $citizenA->id,
        ]);

        // Citizen & Auditor cannot configure risk weights
        $payload = [
            'safety' => 0.40,
            'public_impact' => 0.20,
            'location_importance' => 0.15,
            'issue_duration' => 0.05,
            'emergency_potential' => 0.10,
            'infrastructure_vulnerability' => 0.10,
        ];

        $this->actingAs($citizenA)->withSession(['mfa_verified' => true])
            ->post(route('staff.risk.configure'), $payload)->assertForbidden();

        $this->actingAs($auditorA)->withSession(['mfa_verified' => true])
            ->post(route('staff.risk.configure'), $payload)->assertForbidden();

        // Weights not summing to 1.0 rejected
        $this->actingAs($adminA)->withSession(['mfa_verified' => true])
            ->post(route('staff.risk.configure'), array_merge($payload, ['safety' => 0.90]))
            ->assertSessionHasErrors('weights');

        // Valid weights accepted for Admin A
        $this->actingAs($adminA)->withSession(['mfa_verified' => true])
            ->post(route('staff.risk.configure'), $payload)
            ->assertRedirect();

        // Cross-municipality Admin B blocked from viewing Municipality A incident risk
        $this->actingAs($adminB)->withSession(['mfa_verified' => true])
            ->get(route('staff.risk.show', $incidentA))
            ->assertForbidden();
    }

    public function test_intelligence_job_is_idempotent_on_retry(): void
    {
        $mun = Municipality::factory()->create();
        $ward = Ward::factory()->create(['municipality_id' => $mun->id]);
        $citizen = $this->createUser(RoleSlug::CITIZEN, $mun);

        $incident = Incident::factory()->create([
            'municipality_id' => $mun->id,
            'ward_id' => $ward->id,
            'category_id' => IncidentCategory::firstOrFail()->id,
            'reporter_id' => $citizen->id,
        ]);

        $job = new ProcessIncidentIntelligenceJob($incident->id, 'incident_submitted');
        app()->call([$job, 'handle']);
        app()->call([$job, 'handle']);

        $this->assertDatabaseCount('risk_assessments', 1);
    }
}
