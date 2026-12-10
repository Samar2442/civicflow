<?php

namespace Tests\Feature;

use App\Enums\RoleSlug;
use App\Models\Department;
use App\Models\Municipality;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RbacAndRoleDashboardsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function createUserWithRole(RoleSlug $roleSlug, ?Municipality $municipality = null, ?Department $department = null): User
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

    public function test_all_seven_roles_can_access_their_own_dashboard(): void
    {
        $municipality = Municipality::factory()->create();
        $department = Department::factory()->create(['municipality_id' => $municipality->id]);

        $cases = [
            [RoleSlug::SUPER_ADMIN, null, null],
            [RoleSlug::MUNICIPAL_ADMIN, $municipality, null],
            [RoleSlug::DEPARTMENT_HEAD, $municipality, $department],
            [RoleSlug::FIELD_OFFICER, $municipality, $department],
            [RoleSlug::CONTRACTOR, $municipality, null],
            [RoleSlug::CITIZEN, $municipality, null],
            [RoleSlug::AUDITOR, $municipality, null],
        ];

        foreach ($cases as [$roleSlug, $mun, $dept]) {
            $user = $this->createUserWithRole($roleSlug, $mun, $dept);

            $this->actingAs($user)
                ->withSession(['mfa_verified' => true])
                ->get(route($roleSlug->dashboardRoute()))
                ->assertOk();
        }
    }

    public function test_unauthorized_role_cannot_access_other_role_dashboards(): void
    {
        $municipality = Municipality::factory()->create();
        $citizen = $this->createUserWithRole(RoleSlug::CITIZEN, $municipality);

        $forbiddenRoutes = [
            'dashboard.super-admin',
            'dashboard.municipal-admin',
            'dashboard.department-head',
            'dashboard.field-officer',
            'dashboard.contractor',
            'dashboard.auditor',
        ];

        foreach ($forbiddenRoutes as $routeName) {
            $this->actingAs($citizen)
                ->withSession(['mfa_verified' => true])
                ->get(route($routeName))
                ->assertForbidden();
        }
    }
}
