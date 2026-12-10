<?php

namespace Tests\Feature;

use App\Enums\IncidentStatus;
use App\Enums\InspectionStatus;
use App\Enums\RoleSlug;
use App\Models\Department;
use App\Models\EmergencyAlert;
use App\Models\Incident;
use App\Models\IncidentCategory;
use App\Models\Inspection;
use App\Models\Municipality;
use App\Models\OfflineSyncOperation;
use App\Models\Role;
use App\Models\User;
use App\Models\Ward;
use Database\Seeders\AssetCategorySeeder;
use Database\Seeders\IncidentCategorySeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class Phase7CommunityAndPwaTest extends TestCase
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

    public function test_field_officer_offline_pwa_sync_is_idempotent_and_blocks_cross_municipality(): void
    {
        $munA = Municipality::create(['name' => 'Metro A', 'code' => 'MTR-A', 'is_active' => true]);
        $munB = Municipality::create(['name' => 'Metro B', 'code' => 'MTR-B', 'is_active' => true]);
        $deptA = Department::create(['municipality_id' => $munA->id, 'name' => 'Roads', 'code' => 'RDS', 'is_active' => true]);
        $wardA = Ward::create(['municipality_id' => $munA->id, 'name' => 'Ward 1', 'code' => 'W1', 'is_active' => true]);
        $cat = IncidentCategory::firstOrFail();

        $officerA = $this->createUser(RoleSlug::FIELD_OFFICER, $munA, $deptA);
        $officerB = $this->createUser(RoleSlug::FIELD_OFFICER, $munB);
        $citizenA = $this->createUser(RoleSlug::CITIZEN, $munA);

        $incident = Incident::create([
            'reference_code' => 'CVF-2026-700001',
            'municipality_id' => $munA->id,
            'ward_id' => $wardA->id,
            'department_id' => $deptA->id,
            'category_id' => $cat->id,
            'reporter_id' => $citizenA->id,
            'title' => 'Collapsed culvert',
            'description' => 'Culvert collapsed near school.',
            'latitude' => 40.7128,
            'longitude' => -74.0060,
            'location' => DB::raw('ST_SRID(POINT(-74.0060, 40.7128), 4326)'),
            'address' => '100 Main St',
            'status' => IncidentStatus::INSPECTION_PENDING,
        ]);

        $inspection = Inspection::create([
            'reference_code' => 'INSP-2026-700001',
            'incident_id' => $incident->id,
            'municipality_id' => $munA->id,
            'ward_id' => $wardA->id,
            'department_id' => $deptA->id,
            'inspector_id' => $officerA->id,
            'scheduled_by' => $officerA->id,
            'scheduled_at' => now(),
            'status' => InspectionStatus::ASSIGNED,
        ]);

        $uuid = (string) Str::uuid();
        $payload = [
            'operations' => [[
                'client_uuid' => $uuid,
                'operation_type' => 'inspection_submit',
                'entity_type' => 'inspection',
                'entity_id' => $inspection->id,
                'payload' => [
                    'observed_condition' => 'poor',
                    'damage_severity' => 'high',
                    'safety_assessment' => 'hazardous',
                    'description' => 'Verified structural culvert failure on site.',
                    'recommended_action' => 'Replace culvert pipe immediately.',
                ],
            ]],
        ];

        // Officer B from Municipality B cannot sync Municipality A inspection
        $crossRes = $this->actingAs($officerB)->postJson(route('operations.pwa.sync'), $payload);
        $crossRes->assertForbidden();

        // Officer A syncs successfully
        $okRes = $this->actingAs($officerA)->postJson(route('operations.pwa.sync'), $payload);
        $okRes->assertOk()->assertJsonPath('results.0.sync_status', 'synced');
        $this->assertEquals(InspectionStatus::AWAITING_REVIEW, $inspection->fresh()->status);

        // Replay with same UUID is idempotent
        $replayRes = $this->actingAs($officerA)->postJson(route('operations.pwa.sync'), $payload);
        $replayRes->assertOk()->assertJsonPath('results.0.sync_status', 'synced');
        $this->assertEquals(1, OfflineSyncOperation::where('client_uuid', $uuid)->count());
    }

    public function test_community_verification_prevents_duplicates_and_flags_conflict_for_reinspection(): void
    {
        $mun = Municipality::create(['name' => 'Metro C', 'code' => 'MTR-C', 'is_active' => true]);
        $ward = Ward::create(['municipality_id' => $mun->id, 'name' => 'Ward 1', 'code' => 'W1', 'is_active' => true]);
        $cat = IncidentCategory::firstOrFail();

        $citizen1 = $this->createUser(RoleSlug::CITIZEN, $mun);
        $citizen2 = $this->createUser(RoleSlug::CITIZEN, $mun);
        $citizen3 = $this->createUser(RoleSlug::CITIZEN, $mun);

        $incident = Incident::create([
            'reference_code' => 'CVF-2026-700002',
            'municipality_id' => $mun->id,
            'ward_id' => $ward->id,
            'category_id' => $cat->id,
            'reporter_id' => $citizen1->id,
            'title' => 'Pothole repair check',
            'description' => 'Large pothole repaired.',
            'latitude' => 40.7128,
            'longitude' => -74.0060,
            'location' => DB::raw('ST_SRID(POINT(-74.0060, 40.7128), 4326)'),
            'address' => '200 Oak Ave',
            'status' => IncidentStatus::AWAITING_CITIZEN_VERIFICATION,
            'priority_level' => 'critical',
        ]);

        // Citizen 1 submits repair_complete (must NOT auto-close critical incident)
        $this->actingAs($citizen1)
            ->post(route('community.verification.store', $incident), [
                'verification_status' => 'repair_complete',
                'comments' => 'Looks patched.',
            ])
            ->assertRedirect();

        $this->assertEquals(IncidentStatus::AWAITING_CITIZEN_VERIFICATION, $incident->fresh()->status);

        // Citizen 1 duplicate verification is rejected
        $this->actingAs($citizen1)
            ->post(route('community.verification.store', $incident), [
                'verification_status' => 'repair_complete',
            ])
            ->assertSessionHasErrors('verification');

        // Citizen 2 and Citizen 3 report issue persists / poor quality -> automatically reopens for official reinspection
        $this->actingAs($citizen2)
            ->post(route('community.verification.store', $incident), [
                'verification_status' => 'issue_persists',
                'comments' => 'Surface sank again after rain.',
            ])
            ->assertRedirect();

        $this->actingAs($citizen3)
            ->post(route('community.verification.store', $incident), [
                'verification_status' => 'poor_quality',
                'comments' => 'Asphalt already crumbling.',
            ])
            ->assertRedirect();

        $this->assertEquals(IncidentStatus::REOPENED, $incident->fresh()->status);
    }

    public function test_emergency_alert_lifecycle_and_rbac(): void
    {
        $mun = Municipality::create(['name' => 'Metro D', 'code' => 'MTR-D', 'is_active' => true]);
        $ward = Ward::create(['municipality_id' => $mun->id, 'name' => 'Ward 2', 'code' => 'W2', 'is_active' => true]);

        $admin = $this->createUser(RoleSlug::MUNICIPAL_ADMIN, $mun);
        $officer = $this->createUser(RoleSlug::FIELD_OFFICER, $mun);
        $citizen = $this->createUser(RoleSlug::CITIZEN, $mun);

        // Citizen cannot publish
        $this->actingAs($citizen)->post(route('alerts.store'), [
            'category' => 'flooding',
            'severity' => 'critical',
            'title' => 'Unauthorized alert',
            'instructions' => 'Evacuate.',
        ])->assertForbidden();

        // Admin publishes
        $this->actingAs($admin)->post(route('alerts.store'), [
            'ward_id' => $ward->id,
            'category' => 'flooding',
            'severity' => 'emergency',
            'title' => 'Flash Flood Warning in Ward 2',
            'instructions' => 'Avoid underpasses immediately.',
        ])->assertRedirect(route('alerts.manage'));

        $alert = EmergencyAlert::firstOrFail();
        $this->assertEquals('active', $alert->status);

        // Citizen can view public alert board
        $this->actingAs($citizen)->get(route('alerts.public'))
            ->assertOk()
            ->assertSee('Flash Flood Warning in Ward 2');

        // Officer acknowledges
        $this->actingAs($officer)->post(route('alerts.acknowledge', $alert))->assertRedirect();
        $this->assertEquals('acknowledged', $alert->fresh()->status);

        // Admin withdraws with reason
        $this->actingAs($admin)->post(route('alerts.withdraw', $alert), [
            'withdrawal_reason' => 'Water levels receded and roads reopened.',
        ])->assertRedirect();

        $this->assertEquals('withdrawn', $alert->fresh()->status);
    }
}
