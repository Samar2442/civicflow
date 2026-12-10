<?php

namespace Tests\Feature;

use App\Enums\AssetCondition;
use App\Enums\ContractorVerificationStatus;
use App\Enums\IncidentStatus;
use App\Enums\InspectionStatus;
use App\Enums\PriorityLevel;
use App\Enums\RoleSlug;
use App\Enums\WorkOrderStatus;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\Contractor;
use App\Models\Department;
use App\Models\Incident;
use App\Models\IncidentCategory;
use App\Models\Inspection;
use App\Models\Municipality;
use App\Models\Role;
use App\Models\User;
use App\Models\Ward;
use App\Models\WorkOrder;
use Database\Seeders\AssetCategorySeeder;
use Database\Seeders\IncidentCategorySeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase5OperationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(AssetCategorySeeder::class);
        $this->seed(IncidentCategorySeeder::class);
    }

    private function createUser(RoleSlug $roleSlug, Municipality $mun, ?Department $dept = null): User
    {
        $user = User::factory()->create([
            'municipality_id' => $mun->id,
            'department_id' => $dept?->id,
            'is_active' => true,
        ]);

        $role = Role::where('slug', $roleSlug->value)->firstOrFail();
        $user->roles()->attach($role->id, ['municipality_id' => $mun->id]);

        return $user;
    }

    public function test_inspection_workflow_and_separation_of_duties(): void
    {
        Storage::fake('local');

        $mun = Municipality::factory()->create();
        $ward = Ward::factory()->create(['municipality_id' => $mun->id]);
        $dept = Department::factory()->create(['municipality_id' => $mun->id]);
        $citizen = $this->createUser(RoleSlug::CITIZEN, $mun);
        $officer = $this->createUser(RoleSlug::FIELD_OFFICER, $mun, $dept);
        $deptHead = $this->createUser(RoleSlug::DEPARTMENT_HEAD, $mun, $dept);

        $incident = Incident::factory()->create([
            'municipality_id' => $mun->id,
            'ward_id' => $ward->id,
            'department_id' => $dept->id,
            'category_id' => IncidentCategory::firstOrFail()->id,
            'reporter_id' => $citizen->id,
            'status' => IncidentStatus::ACCEPTED,
        ]);

        // Schedule inspection
        $this->actingAs($deptHead)->withSession(['mfa_verified' => true])
            ->post(route('operations.inspections.store'), [
                'incident_id' => $incident->id,
                'department_id' => $dept->id,
                'inspector_id' => $officer->id,
            ])
            ->assertRedirect();

        $inspection = Inspection::firstOrFail();
        $this->assertSame(InspectionStatus::ASSIGNED, $inspection->status);

        // Officer submits findings + photo
        $this->actingAs($officer)->withSession(['mfa_verified' => true])
            ->post(route('operations.inspections.submit', $inspection), [
                'observed_condition' => AssetCondition::POOR->value,
                'safety_assessment' => 'Exposed rebar hazard',
                'damage_severity' => 'high',
                'description' => 'Concrete spalling observed on culvert wall.',
                'recommended_action' => 'Immediate structural patching',
                'estimated_repair_cost' => 3500.00,
                'evidence' => [UploadedFile::fake()->image('site.jpg')],
            ])
            ->assertRedirect();

        $this->assertSame(InspectionStatus::AWAITING_REVIEW, $inspection->fresh()->status);

        // Inspector cannot approve own inspection
        $this->actingAs($officer)->withSession(['mfa_verified' => true])
            ->post(route('operations.inspections.review', $inspection), [
                'decision' => 'approved',
            ])
            ->assertForbidden();

        // Department Head approves
        $this->actingAs($deptHead)->withSession(['mfa_verified' => true])
            ->post(route('operations.inspections.review', $inspection), [
                'decision' => 'approved',
                'review_notes' => 'Proceed to work order.',
            ])
            ->assertRedirect();

        $this->assertSame(InspectionStatus::APPROVED, $inspection->fresh()->status);
        $this->assertSame(IncidentStatus::WORK_ORDER_PENDING, $incident->fresh()->status);
    }

    public function test_end_to_end_work_order_contractor_rework_verification_and_performance(): void
    {
        Storage::fake('local');

        $mun = Municipality::factory()->create();
        $ward = Ward::factory()->create(['municipality_id' => $mun->id]);
        $dept = Department::factory()->create(['municipality_id' => $mun->id]);
        $asset = Asset::factory()->create([
            'municipality_id' => $mun->id,
            'ward_id' => $ward->id,
            'department_id' => $dept->id,
            'category_id' => AssetCategory::firstOrFail()->id,
        ]);

        $citizen = $this->createUser(RoleSlug::CITIZEN, $mun);
        $officer = $this->createUser(RoleSlug::FIELD_OFFICER, $mun, $dept);
        $deptHead = $this->createUser(RoleSlug::DEPARTMENT_HEAD, $mun, $dept);
        $admin = $this->createUser(RoleSlug::MUNICIPAL_ADMIN, $mun);
        $contractorUser = $this->createUser(RoleSlug::CONTRACTOR, $mun);
        $otherContractorUser = $this->createUser(RoleSlug::CONTRACTOR, $mun);

        $incident = Incident::factory()->create([
            'municipality_id' => $mun->id,
            'ward_id' => $ward->id,
            'department_id' => $dept->id,
            'asset_id' => $asset->id,
            'category_id' => IncidentCategory::firstOrFail()->id,
            'reporter_id' => $citizen->id,
            'status' => IncidentStatus::WORK_ORDER_PENDING,
        ]);

        // Register & verify contractor
        $this->actingAs($admin)->withSession(['mfa_verified' => true])
            ->post(route('operations.contractors.store'), [
                'municipality_id' => $mun->id,
                'user_id' => $contractorUser->id,
                'business_name' => 'Metro Civil Works LLC',
                'contact_person' => 'Bob Builder',
                'email' => 'bob@metrocivil.test',
                'phone' => '555-0199',
                'registration_number' => 'REG-99881',
            ])
            ->assertRedirect();

        $contractor = Contractor::firstOrFail();

        // Create work order as Officer
        $this->actingAs($officer)->withSession(['mfa_verified' => true])
            ->post(route('operations.work-orders.store'), [
                'incident_id' => $incident->id,
                'department_id' => $dept->id,
                'title' => 'Culvert Wall Concrete Repair',
                'description' => 'Patch and reinforce culvert wall.',
                'priority' => PriorityLevel::HIGH->value,
                'estimated_cost' => 3500.00,
                'expected_completion_date' => now()->addDays(5)->toDateString(),
                'submit_for_approval' => '1',
            ])
            ->assertRedirect();

        $wo = WorkOrder::firstOrFail();

        // Creator cannot approve own work order
        $this->actingAs($officer)->withSession(['mfa_verified' => true])
            ->post(route('operations.work-orders.approve', $wo), ['decision' => 'approved'])
            ->assertForbidden();

        // Dept Head approves
        $this->actingAs($deptHead)->withSession(['mfa_verified' => true])
            ->post(route('operations.work-orders.approve', $wo), [
                'decision' => 'approved',
                'approved_amount' => 3500.00,
            ])
            ->assertRedirect();

        // Unverified contractor cannot be assigned
        $this->actingAs($deptHead)->withSession(['mfa_verified' => true])
            ->post(route('operations.work-orders.assign', $wo), ['contractor_id' => $contractor->id])
            ->assertSessionHasErrors('contractor_id');

        // Verify contractor, then assign
        $this->actingAs($admin)->withSession(['mfa_verified' => true])
            ->post(route('operations.contractors.verify', $contractor), [
                'verification_status' => ContractorVerificationStatus::VERIFIED->value,
            ])
            ->assertRedirect();

        $this->actingAs($deptHead)->withSession(['mfa_verified' => true])
            ->post(route('operations.work-orders.assign', $wo), ['contractor_id' => $contractor->id])
            ->assertRedirect();

        // Other contractor cannot view assigned work order
        $this->actingAs($otherContractorUser)->withSession(['mfa_verified' => true])
            ->get(route('operations.work-orders.show', $wo))
            ->assertForbidden();

        // Assigned contractor accepts, starts, uploads before/after evidence, and submits
        $this->actingAs($contractorUser)->withSession(['mfa_verified' => true])
            ->post(route('operations.work-orders.respond', $wo), ['accept' => '1'])
            ->assertRedirect();
        $this->actingAs($contractorUser)->withSession(['mfa_verified' => true])
            ->post(route('operations.work-orders.start', $wo))
            ->assertRedirect();
        $this->actingAs($contractorUser)->withSession(['mfa_verified' => true])
            ->post(route('operations.work-orders.evidence', $wo), [
                'stage' => 'before',
                'title' => 'Before repair',
                'file' => UploadedFile::fake()->image('before.jpg'),
            ])->assertRedirect();
        $this->actingAs($contractorUser)->withSession(['mfa_verified' => true])
            ->post(route('operations.work-orders.evidence', $wo), [
                'stage' => 'after',
                'title' => 'After repair',
                'file' => UploadedFile::fake()->image('after.jpg'),
            ])->assertRedirect();
        $this->actingAs($contractorUser)->withSession(['mfa_verified' => true])
            ->post(route('operations.work-orders.submit', $wo), [
                'completion_notes' => 'Completed concrete patching.',
                'actual_cost' => 3400.00,
                'contractor_declaration' => '1',
            ])->assertRedirect();

        // Contractor cannot verify own work
        $this->actingAs($contractorUser)->withSession(['mfa_verified' => true])
            ->post(route('operations.work-orders.verify', $wo), [
                'approved' => '1',
                'verification_notes' => 'Self-approved',
            ])->assertForbidden();

        // Officer requests rework -> rework_count = 1
        $this->actingAs($officer)->withSession(['mfa_verified' => true])
            ->post(route('operations.work-orders.verify', $wo), [
                'approved' => '0',
                'verification_notes' => 'Surface finish uneven; polish required.',
            ])->assertRedirect();

        $this->assertSame(WorkOrderStatus::REWORK_REQUIRED, $wo->fresh()->status);
        $this->assertSame(1, $wo->fresh()->rework_count);

        // Contractor resubmits & Officer approves
        $this->actingAs($contractorUser)->withSession(['mfa_verified' => true])
            ->post(route('operations.work-orders.submit', $wo), [
                'completion_notes' => 'Re-finished surface.',
                'actual_cost' => 3400.00,
                'contractor_declaration' => '1',
            ])->assertRedirect();

        $this->actingAs($officer)->withSession(['mfa_verified' => true])
            ->post(route('operations.work-orders.verify', $wo), [
                'approved' => '1',
                'verification_notes' => 'Verified satisfactory.',
            ])->assertRedirect();

        $this->assertSame(WorkOrderStatus::COMPLETED, $wo->fresh()->status);
        $this->assertSame(IncidentStatus::RESOLVED, $incident->fresh()->status);
        $this->assertDatabaseHas('asset_maintenance_histories', ['asset_id' => $asset->id]);
        $this->assertDatabaseHas('contractor_performance', [
            'contractor_id' => $contractor->id,
            'completed_work_orders_count' => 1,
        ]);
    }
}
