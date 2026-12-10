<?php

namespace Tests\Feature;

use App\Enums\RoleSlug;
use App\Models\AuditLog;
use App\Models\Municipality;
use App\Models\Role;
use App\Models\User;
use App\Services\UserRoleService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityAndIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function createUserWithRole(RoleSlug $roleSlug, ?Municipality $municipality = null): User
    {
        $user = User::factory()->create([
            'municipality_id' => $municipality?->id,
            'is_active' => true,
        ]);

        $role = Role::where('slug', $roleSlug->value)->firstOrFail();
        $user->roles()->attach($role->id, ['municipality_id' => $municipality?->id]);

        return $user;
    }

    public function test_unauthenticated_users_are_redirected_from_protected_dashboards(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('dashboard.super-admin'))->assertRedirect(route('login'));
        $this->get(route('dashboard.auditor'))->assertRedirect(route('login'));
    }

    public function test_users_cannot_modify_their_own_roles(): void
    {
        $municipality = Municipality::factory()->create();
        $admin = $this->createUserWithRole(RoleSlug::MUNICIPAL_ADMIN, $municipality);
        $superAdminRole = Role::where('slug', RoleSlug::SUPER_ADMIN->value)->firstOrFail();

        $this->actingAs($admin)
            ->withSession(['mfa_verified' => true])
            ->post(route('admin.users.roles.assign', $admin), [
                'role_id' => $superAdminRole->id,
            ])
            ->assertForbidden();

        $this->expectException(AuthorizationException::class);
        app(UserRoleService::class)->assignRole($admin, $admin, $superAdminRole);
    }

    public function test_super_admin_cannot_modify_their_own_roles_either(): void
    {
        $superAdmin = $this->createUserWithRole(RoleSlug::SUPER_ADMIN);
        $auditorRole = Role::where('slug', RoleSlug::AUDITOR->value)->firstOrFail();

        $this->actingAs($superAdmin)
            ->withSession(['mfa_verified' => true])
            ->post(route('admin.users.roles.assign', $superAdmin), [
                'role_id' => $auditorRole->id,
            ])
            ->assertForbidden();
    }

    public function test_cross_municipality_access_is_blocked(): void
    {
        $munA = Municipality::factory()->create();
        $munB = Municipality::factory()->create();

        $adminA = $this->createUserWithRole(RoleSlug::MUNICIPAL_ADMIN, $munA);

        $this->actingAs($adminA)
            ->withSession(['mfa_verified' => true])
            ->get(route('municipalities.show', $munA))
            ->assertOk();

        $this->actingAs($adminA)
            ->withSession(['mfa_verified' => true])
            ->get(route('municipalities.show', $munB))
            ->assertForbidden();
    }

    public function test_municipal_admin_cannot_escalate_privileges_to_super_admin_or_cross_municipality(): void
    {
        $munA = Municipality::factory()->create();
        $munB = Municipality::factory()->create();

        $adminA = $this->createUserWithRole(RoleSlug::MUNICIPAL_ADMIN, $munA);
        $targetInA = $this->createUserWithRole(RoleSlug::CITIZEN, $munA);
        $targetInB = $this->createUserWithRole(RoleSlug::CITIZEN, $munB);

        $superAdminRole = Role::where('slug', RoleSlug::SUPER_ADMIN->value)->firstOrFail();
        $fieldOfficerRole = Role::where('slug', RoleSlug::FIELD_OFFICER->value)->firstOrFail();

        // Attempt to assign super_admin role
        $this->actingAs($adminA)
            ->withSession(['mfa_verified' => true])
            ->post(route('admin.users.roles.assign', $targetInA), [
                'role_id' => $superAdminRole->id,
            ])
            ->assertForbidden();

        // Attempt to assign role to user in Municipality B
        $this->actingAs($adminA)
            ->withSession(['mfa_verified' => true])
            ->post(route('admin.users.roles.assign', $targetInB), [
                'role_id' => $fieldOfficerRole->id,
            ])
            ->assertForbidden();

        // Authorized assignment in Municipality A succeeds and writes AuditLog
        $this->actingAs($adminA)
            ->withSession(['mfa_verified' => true])
            ->post(route('admin.users.roles.assign', $targetInA), [
                'role_id' => $fieldOfficerRole->id,
            ])
            ->assertRedirect();

        $this->assertTrue($targetInA->fresh()->hasRole(RoleSlug::FIELD_OFFICER));
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user.role_assigned',
            'user_id' => $adminA->id,
            'auditable_id' => $targetInA->id,
            'municipality_id' => $munA->id,
        ]);
    }

    public function test_role_permission_boundaries_for_auditor_field_officer_and_contractor(): void
    {
        $municipality = Municipality::factory()->create();
        $auditor = $this->createUserWithRole(RoleSlug::AUDITOR, $municipality);
        $fieldOfficer = $this->createUserWithRole(RoleSlug::FIELD_OFFICER, $municipality);
        $contractor = $this->createUserWithRole(RoleSlug::CONTRACTOR, $municipality);

        // Auditor is strictly read-only
        $this->assertTrue($auditor->hasPermission('audit.view'));
        $this->assertTrue($auditor->hasPermission('finance.view'));
        $this->assertFalse($auditor->hasPermission('finance.approve'));
        $this->assertFalse($auditor->hasPermission('role.assign'));
        $this->assertFalse($auditor->can('create', AuditLog::class));

        // Field Officer cannot edit or approve finances
        $this->assertFalse($fieldOfficer->hasPermission('finance.create_expenditure'));
        $this->assertFalse($fieldOfficer->hasPermission('finance.approve'));

        // Contractor cannot verify/approve their own work
        $this->assertFalse($contractor->hasPermission('inspection.verify_work'));
    }
}
