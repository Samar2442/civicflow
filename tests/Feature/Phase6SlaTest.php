<?php

namespace Tests\Feature;

use App\Enums\PriorityLevel;
use App\Enums\RoleSlug;
use App\Models\Incident;
use App\Models\IncidentCategory;
use App\Models\MunicipalHoliday;
use App\Models\Municipality;
use App\Models\Role;
use App\Models\SlaPolicy;
use App\Models\SlaTracking;
use App\Models\User;
use App\Models\Ward;
use App\Services\SlaService;
use Carbon\Carbon;
use Database\Seeders\IncidentCategorySeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SlaPolicySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase6SlaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(IncidentCategorySeeder::class);
        $this->seed(SlaPolicySeeder::class);
    }

    private function createUser(RoleSlug $roleSlug, Municipality $mun): User
    {
        $user = User::factory()->create([
            'municipality_id' => $mun->id,
            'is_active' => true,
        ]);

        $role = Role::where('slug', $roleSlug->value)->firstOrFail();
        $user->roles()->attach($role->id, ['municipality_id' => $mun->id]);

        return $user;
    }

    public function test_working_hours_and_holiday_deadline_calculation(): void
    {
        $mun = Municipality::factory()->create();

        // Friday 2026-12-11 at 16:00 UTC, 120 working minutes with 09:00-17:00, and Monday 2026-12-14 is a holiday
        MunicipalHoliday::create([
            'municipality_id' => $mun->id,
            'holiday_date' => '2026-12-14',
            'name' => 'Civic Holiday',
        ]);

        $policy = SlaPolicy::create([
            'municipality_id' => $mun->id,
            'priority_level' => PriorityLevel::HIGH->value,
            'response_minutes' => 60,
            'resolution_minutes' => 120,
            'working_hours_only' => true,
            'work_start_hour' => 9,
            'work_end_hour' => 17,
            'timezone' => 'UTC',
            'is_active' => true,
        ]);

        $start = Carbon::create(2026, 12, 11, 16, 0, 0, 'UTC'); // Friday 16:00 -> 60 mins left today
        $due = app(SlaService::class)->calculateDeadline($start, 120, $policy, $mun->id);

        // Skips Sat Dec 12, Sun Dec 13, Mon Dec 14 (holiday) -> finishes Tue Dec 15 at 10:00 UTC
        $this->assertSame('2026-12-15 10:00:00', $due->format('Y-m-d H:i:s'));
    }

    public function test_sla_breach_escalation_is_idempotent_and_sends_notifications_without_duplicates(): void
    {
        $mun = Municipality::factory()->create();
        $ward = Ward::factory()->create(['municipality_id' => $mun->id]);
        $citizen = $this->createUser(RoleSlug::CITIZEN, $mun);
        $officer = $this->createUser(RoleSlug::FIELD_OFFICER, $mun);

        $incident = Incident::factory()->create([
            'municipality_id' => $mun->id,
            'ward_id' => $ward->id,
            'category_id' => IncidentCategory::firstOrFail()->id,
            'reporter_id' => $citizen->id,
            'priority_level' => PriorityLevel::CRITICAL,
            'submitted_at' => now()->subHours(10),
        ]);

        $slaService = app(SlaService::class);
        $tracking = $slaService->startTracking($incident);

        // Force resolution_due_at into the past to simulate breach
        $tracking->update([
            'started_at' => now()->subHours(10),
            'resolution_due_at' => now()->subHour(),
        ]);

        // Run evaluation twice
        $slaService->evaluateAllTrackings();
        $this->assertSame('breached', $tracking->fresh()->status);
        $this->assertSame(1, $tracking->fresh()->current_escalation_level);
        $this->assertDatabaseCount('sla_escalations', 1);
        $this->assertCount(1, $officer->fresh()->notifications);

        // Second run escalates to level 2 (Dept Head) without duplicating level 1
        $deptHead = $this->createUser(RoleSlug::DEPARTMENT_HEAD, $mun);
        $slaService->evaluateAllTrackings();
        $this->assertSame(2, $tracking->fresh()->current_escalation_level);
        $this->assertDatabaseCount('sla_escalations', 2);
        $this->assertCount(1, $officer->fresh()->notifications);
        $this->assertCount(1, $deptHead->fresh()->notifications);
    }

    public function test_sla_pause_exception_stops_breach_and_is_audited(): void
    {
        $mun = Municipality::factory()->create();
        $ward = Ward::factory()->create(['municipality_id' => $mun->id]);
        $citizen = $this->createUser(RoleSlug::CITIZEN, $mun);
        $admin = $this->createUser(RoleSlug::MUNICIPAL_ADMIN, $mun);

        $incident = Incident::factory()->create([
            'municipality_id' => $mun->id,
            'ward_id' => $ward->id,
            'category_id' => IncidentCategory::firstOrFail()->id,
            'reporter_id' => $citizen->id,
            'priority_level' => PriorityLevel::HIGH,
        ]);

        $tracking = app(SlaService::class)->startTracking($incident);

        $this->actingAs($admin)->withSession(['mfa_verified' => true])
            ->post(route('sla.trackings.pause', $tracking), [
                'reason' => 'Awaiting utility clearance from regional grid.',
            ])->assertRedirect();

        $this->assertTrue($tracking->fresh()->is_paused);
        $this->assertSame('paused', $tracking->fresh()->status);
        $this->assertDatabaseHas('sla_exceptions', [
            'sla_tracking_id' => $tracking->id,
            'status' => 'approved',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'sla.paused',
            'municipality_id' => $mun->id,
        ]);
    }
}
