<?php

namespace Tests\Feature;

use App\Enums\IncidentStatus;
use App\Enums\RoleSlug;
use App\Models\Department;
use App\Models\Incident;
use App\Models\IncidentCategory;
use App\Models\Municipality;
use App\Models\Role;
use App\Models\User;
use App\Models\Ward;
use Database\Seeders\IncidentCategorySeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase3IncidentIntakeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(IncidentCategorySeeder::class);
    }

    private function createUser(RoleSlug $roleSlug, ?Municipality $municipality = null, ?Department $department = null): User
    {
        $user = User::factory()->create([
            'municipality_id' => $municipality?->id,
            'department_id' => $department?->id,
            'is_active' => true,
        ]);

        $role = Role::where('slug', $roleSlug->value)->firstOrFail();
        $user->roles()->attach($role->id, ['municipality_id' => $municipality?->id]);

        return $user;
    }

    public function test_citizen_can_submit_incident_with_evidence_and_unique_reference(): void
    {
        Storage::fake('local');

        $mun = Municipality::factory()->create();
        $ward = Ward::factory()->create(['municipality_id' => $mun->id]);
        $category = IncidentCategory::firstOrFail();
        $citizen = $this->createUser(RoleSlug::CITIZEN, $mun);

        $image = UploadedFile::fake()->image('pothole.jpg', 800, 600);

        $res1 = $this->actingAs($citizen)
            ->withSession(['mfa_verified' => true])
            ->post(route('citizen.incidents.store'), [
                'title' => 'Large pothole on Elm Avenue',
                'description' => 'Deep pothole causing vehicles to swerve near crosswalk.',
                'category_id' => $category->id,
                'subcategory' => 'Deep pothole',
                'municipality_id' => $mun->id,
                'ward_id' => $ward->id,
                'latitude' => 40.7128,
                'longitude' => -74.0060,
                'address' => '120 Elm Ave',
                'consent_accepted' => '1',
                'evidence' => [$image],
            ]);

        $incident1 = Incident::firstOrFail();
        $res1->assertRedirect(route('citizen.incidents.show', $incident1));
        $this->assertMatchesRegularExpression('/^CVF-\d{4}-000001$/', $incident1->reference_code);
        $this->assertDatabaseHas('incident_evidence', [
            'incident_id' => $incident1->id,
            'disk' => 'local',
            'evidence_type' => 'image',
        ]);
        $this->assertDatabaseHas('incident_status_history', [
            'incident_id' => $incident1->id,
            'new_status' => IncidentStatus::SUBMITTED->value,
        ]);

        // Second submission gets sequential unique code
        $this->actingAs($citizen)
            ->withSession(['mfa_verified' => true])
            ->post(route('citizen.incidents.store'), [
                'title' => 'Second street issue',
                'description' => 'Broken streetlight at the corner of 5th and Main.',
                'category_id' => $category->id,
                'municipality_id' => $mun->id,
                'ward_id' => $ward->id,
                'latitude' => 40.7130,
                'longitude' => -74.0050,
                'consent_accepted' => '1',
            ])
            ->assertRedirect();

        $incident2 = Incident::where('id', '!=', $incident1->id)->firstOrFail();
        $this->assertMatchesRegularExpression('/^CVF-\d{4}-000002$/', $incident2->reference_code);
    }

    public function test_validation_rejects_missing_fields_bad_coordinates_unsafe_mime_and_oversized_files(): void
    {
        Storage::fake('local');

        $mun = Municipality::factory()->create();
        $ward = Ward::factory()->create(['municipality_id' => $mun->id]);
        $category = IncidentCategory::firstOrFail();
        $citizen = $this->createUser(RoleSlug::CITIZEN, $mun);

        // Missing required fields & bad coordinates
        $this->actingAs($citizen)
            ->withSession(['mfa_verified' => true])
            ->post(route('citizen.incidents.store'), [
                'title' => '',
                'description' => 'short',
                'latitude' => 95.0,
                'longitude' => -190.0,
            ])
            ->assertSessionHasErrors(['title', 'description', 'latitude', 'longitude', 'consent_accepted']);

        // Unsafe MIME type (.php)
        $this->actingAs($citizen)
            ->withSession(['mfa_verified' => true])
            ->post(route('citizen.incidents.store'), [
                'title' => 'Valid title here',
                'description' => 'Valid detailed description of infrastructure failure.',
                'category_id' => $category->id,
                'municipality_id' => $mun->id,
                'ward_id' => $ward->id,
                'latitude' => 40.7128,
                'longitude' => -74.0060,
                'consent_accepted' => '1',
                'evidence' => [UploadedFile::fake()->create('shell.php', 10, 'application/x-php')],
            ])
            ->assertSessionHasErrors('evidence.0');

        // Oversized file (> 15MB)
        $this->actingAs($citizen)
            ->withSession(['mfa_verified' => true])
            ->post(route('citizen.incidents.store'), [
                'title' => 'Valid title here',
                'description' => 'Valid detailed description of infrastructure failure.',
                'category_id' => $category->id,
                'municipality_id' => $mun->id,
                'ward_id' => $ward->id,
                'latitude' => 40.7128,
                'longitude' => -74.0060,
                'consent_accepted' => '1',
                'evidence' => [UploadedFile::fake()->create('huge.pdf', 16000, 'application/pdf')],
            ])
            ->assertSessionHasErrors('evidence.0');
    }

    public function test_citizen_ownership_and_internal_note_privacy_enforced(): void
    {
        Storage::fake('local');

        $mun = Municipality::factory()->create();
        $ward = Ward::factory()->create(['municipality_id' => $mun->id]);
        $category = IncidentCategory::firstOrFail();

        $citizenA = $this->createUser(RoleSlug::CITIZEN, $mun);
        $citizenB = $this->createUser(RoleSlug::CITIZEN, $mun);
        $admin = $this->createUser(RoleSlug::MUNICIPAL_ADMIN, $mun);

        $incident = Incident::factory()->create([
            'municipality_id' => $mun->id,
            'ward_id' => $ward->id,
            'category_id' => $category->id,
            'reporter_id' => $citizenA->id,
            'status' => IncidentStatus::SUBMITTED,
        ]);

        // Citizen B cannot view Citizen A's incident
        $this->actingAs($citizenB)
            ->withSession(['mfa_verified' => true])
            ->get(route('citizen.incidents.show', $incident))
            ->assertForbidden();

        // Admin adds an internal staff note
        $this->actingAs($admin)
            ->withSession(['mfa_verified' => true])
            ->post(route('staff.incidents.comments.store', $incident), [
                'body' => 'CONFIDENTIAL INTERNAL NOTE: Suspected contractor negligence.',
                'is_internal' => '1',
            ])
            ->assertRedirect();

        // Citizen A can view their incident, but NEVER sees the internal note
        $this->actingAs($citizenA)
            ->withSession(['mfa_verified' => true])
            ->get(route('citizen.incidents.show', $incident))
            ->assertOk()
            ->assertDontSee('CONFIDENTIAL INTERNAL NOTE');

        // Admin sees the internal note on staff view
        $this->actingAs($admin)
            ->withSession(['mfa_verified' => true])
            ->get(route('staff.incidents.show', $incident))
            ->assertOk()
            ->assertSee('CONFIDENTIAL INTERNAL NOTE');
    }

    public function test_controlled_lifecycle_transitions_and_municipal_authorization(): void
    {
        $munA = Municipality::factory()->create();
        $munB = Municipality::factory()->create();
        $wardA = Ward::factory()->create(['municipality_id' => $munA->id]);
        $deptA = Department::factory()->create(['municipality_id' => $munA->id]);
        $cat = IncidentCategory::firstOrFail();

        $citizenA = $this->createUser(RoleSlug::CITIZEN, $munA);
        $adminA = $this->createUser(RoleSlug::MUNICIPAL_ADMIN, $munA);
        $adminB = $this->createUser(RoleSlug::MUNICIPAL_ADMIN, $munB);
        $auditorA = $this->createUser(RoleSlug::AUDITOR, $munA);

        $incident = Incident::factory()->create([
            'municipality_id' => $munA->id,
            'ward_id' => $wardA->id,
            'category_id' => $cat->id,
            'reporter_id' => $citizenA->id,
            'status' => IncidentStatus::SUBMITTED,
        ]);

        // Cross-municipality Admin B blocked
        $this->actingAs($adminB)
            ->withSession(['mfa_verified' => true])
            ->get(route('staff.incidents.show', $incident))
            ->assertForbidden();

        // Auditor read-only: can view, cannot transition
        $this->actingAs($auditorA)
            ->withSession(['mfa_verified' => true])
            ->get(route('staff.incidents.show', $incident))
            ->assertOk();

        $this->actingAs($auditorA)
            ->withSession(['mfa_verified' => true])
            ->post(route('staff.incidents.transition', $incident), [
                'status' => IncidentStatus::ACCEPTED->value,
            ])
            ->assertForbidden();

        // Invalid transition (SUBMITTED -> CLOSED) rejected
        $this->actingAs($adminA)
            ->withSession(['mfa_verified' => true])
            ->post(route('staff.incidents.transition', $incident), [
                'status' => IncidentStatus::CLOSED->value,
            ])
            ->assertSessionHasErrors('status');

        // Valid transition (SUBMITTED -> ACCEPTED) + Department assignment
        $this->actingAs($adminA)
            ->withSession(['mfa_verified' => true])
            ->post(route('staff.incidents.transition', $incident), [
                'status' => IncidentStatus::ACCEPTED->value,
                'reason' => 'Verified valid report',
            ])
            ->assertRedirect();

        $this->actingAs($adminA)
            ->withSession(['mfa_verified' => true])
            ->post(route('staff.incidents.assign', $incident), [
                'department_id' => $deptA->id,
                'notes' => 'Dispatching Roads Dept',
            ])
            ->assertRedirect();

        $incident->refresh();
        $this->assertSame(IncidentStatus::ASSIGNED, $incident->status);
        $this->assertSame($deptA->id, $incident->department_id);
        $this->assertDatabaseHas('incident_status_history', [
            'incident_id' => $incident->id,
            'previous_status' => IncidentStatus::ACCEPTED->value,
            'new_status' => IncidentStatus::ASSIGNED->value,
        ]);
    }
}
