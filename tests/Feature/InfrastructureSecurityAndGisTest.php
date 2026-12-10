<?php

namespace Tests\Feature;

use App\Enums\AssetDocumentType;
use App\Enums\RoleSlug;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetDocument;
use App\Models\AssetMaintenanceHistory;
use App\Models\Department;
use App\Models\Municipality;
use App\Models\Role;
use App\Models\User;
use App\Models\Ward;
use Database\Seeders\AssetCategorySeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InfrastructureSecurityAndGisTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(AssetCategorySeeder::class);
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

    public function test_municipality_and_department_isolation_enforced(): void
    {
        $munA = Municipality::factory()->create();
        $munB = Municipality::factory()->create();
        $wardA = Ward::factory()->create(['municipality_id' => $munA->id]);
        $wardB = Ward::factory()->create(['municipality_id' => $munB->id]);
        $deptA1 = Department::factory()->create(['municipality_id' => $munA->id]);
        $deptA2 = Department::factory()->create(['municipality_id' => $munA->id]);
        $deptB = Department::factory()->create(['municipality_id' => $munB->id]);
        $cat = AssetCategory::firstOrFail();

        $assetA1 = Asset::factory()->create(['municipality_id' => $munA->id, 'ward_id' => $wardA->id, 'department_id' => $deptA1->id, 'category_id' => $cat->id]);
        $assetA2 = Asset::factory()->create(['municipality_id' => $munA->id, 'ward_id' => $wardA->id, 'department_id' => $deptA2->id, 'category_id' => $cat->id]);
        $assetB = Asset::factory()->create(['municipality_id' => $munB->id, 'ward_id' => $wardB->id, 'department_id' => $deptB->id, 'category_id' => $cat->id]);

        $adminA = $this->createUser(RoleSlug::MUNICIPAL_ADMIN, $munA);
        $deptHeadA1 = $this->createUser(RoleSlug::DEPARTMENT_HEAD, $munA, $deptA1);

        // Municipal Admin A cannot view Municipality B's asset
        $this->actingAs($adminA)->withSession(['mfa_verified' => true])
            ->get(route('assets.show', $assetB))
            ->assertForbidden();

        // Department Head A1 can view Dept A1 asset, cannot view Dept A2 asset
        $this->actingAs($deptHeadA1)->withSession(['mfa_verified' => true])
            ->get(route('assets.show', $assetA1))
            ->assertOk();

        $this->actingAs($deptHeadA1)->withSession(['mfa_verified' => true])
            ->get(route('assets.show', $assetA2))
            ->assertForbidden();
    }

    public function test_contractor_can_only_access_assigned_assets(): void
    {
        $mun = Municipality::factory()->create();
        $ward = Ward::factory()->create(['municipality_id' => $mun->id]);
        $dept = Department::factory()->create(['municipality_id' => $mun->id]);
        $cat = AssetCategory::firstOrFail();

        $assignedAsset = Asset::factory()->create(['municipality_id' => $mun->id, 'ward_id' => $ward->id, 'department_id' => $dept->id, 'category_id' => $cat->id]);
        $unassignedAsset = Asset::factory()->create(['municipality_id' => $mun->id, 'ward_id' => $ward->id, 'department_id' => $dept->id, 'category_id' => $cat->id]);

        $contractor = $this->createUser(RoleSlug::CONTRACTOR, $mun);

        AssetMaintenanceHistory::create([
            'asset_id' => $assignedAsset->id,
            'municipality_id' => $mun->id,
            'department_id' => $dept->id,
            'contractor_user_id' => $contractor->id,
            'maintenance_type' => 'Repair',
            'description' => 'Assigned culvert repair',
            'started_at' => now(),
        ]);

        $this->actingAs($contractor)->withSession(['mfa_verified' => true])
            ->get(route('assets.show', $assignedAsset))
            ->assertOk()
            ->assertDontSee('Est. Replacement Cost');

        $this->actingAs($contractor)->withSession(['mfa_verified' => true])
            ->get(route('assets.show', $unassignedAsset))
            ->assertForbidden();
    }

    public function test_citizen_only_sees_public_assets_and_cannot_download_private_documents(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('assets/private-plan.pdf', 'secret');

        $mun = Municipality::factory()->create();
        $ward = Ward::factory()->create(['municipality_id' => $mun->id]);
        $dept = Department::factory()->create(['municipality_id' => $mun->id]);
        $cat = AssetCategory::firstOrFail();

        $publicAsset = Asset::factory()->create([
            'municipality_id' => $mun->id,
            'ward_id' => $ward->id,
            'department_id' => $dept->id,
            'category_id' => $cat->id,
            'is_public' => true,
            'estimated_replacement_cost' => 987654.00,
        ]);

        $privateAsset = Asset::factory()->create([
            'municipality_id' => $mun->id,
            'ward_id' => $ward->id,
            'department_id' => $dept->id,
            'category_id' => $cat->id,
            'is_public' => false,
        ]);

        $privateDoc = AssetDocument::create([
            'asset_id' => $publicAsset->id,
            'municipality_id' => $mun->id,
            'document_type' => AssetDocumentType::BLUEPRINT->value,
            'title' => 'Internal Security Blueprint',
            'disk' => 'local',
            'path' => 'assets/private-plan.pdf',
            'original_name' => 'private-plan.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 6,
            'is_public' => false,
        ]);

        $citizen = $this->createUser(RoleSlug::CITIZEN, $mun);

        $this->actingAs($citizen)->withSession(['mfa_verified' => true])
            ->get(route('assets.show', $publicAsset))
            ->assertOk()
            ->assertDontSee('987,654.00');

        $this->actingAs($citizen)->withSession(['mfa_verified' => true])
            ->get(route('assets.show', $privateAsset))
            ->assertForbidden();

        $this->actingAs($citizen)->withSession(['mfa_verified' => true])
            ->get(route('assets.documents.download', [$publicAsset, $privateDoc]))
            ->assertForbidden();
    }

    public function test_auditor_has_strictly_read_only_access(): void
    {
        $mun = Municipality::factory()->create();
        $ward = Ward::factory()->create(['municipality_id' => $mun->id]);
        $dept = Department::factory()->create(['municipality_id' => $mun->id]);
        $cat = AssetCategory::firstOrFail();
        $asset = Asset::factory()->create(['municipality_id' => $mun->id, 'ward_id' => $ward->id, 'department_id' => $dept->id, 'category_id' => $cat->id]);

        $auditor = $this->createUser(RoleSlug::AUDITOR, $mun);

        $this->actingAs($auditor)->withSession(['mfa_verified' => true])
            ->get(route('assets.show', $asset))
            ->assertOk();

        $this->actingAs($auditor)->withSession(['mfa_verified' => true])
            ->get(route('assets.create'))
            ->assertForbidden();

        $this->actingAs($auditor)->withSession(['mfa_verified' => true])
            ->get(route('assets.edit', $asset))
            ->assertForbidden();

        $this->actingAs($auditor)->withSession(['mfa_verified' => true])
            ->delete(route('assets.archive', $asset))
            ->assertForbidden();
    }

    public function test_gis_endpoint_authorization_and_municipality_scoping(): void
    {
        $this->getJson(route('infrastructure.gis.assets'))->assertUnauthorized();

        $munA = Municipality::factory()->create();
        $munB = Municipality::factory()->create();
        $wardA = Ward::factory()->create(['municipality_id' => $munA->id]);
        $wardB = Ward::factory()->create(['municipality_id' => $munB->id]);
        $deptA = Department::factory()->create(['municipality_id' => $munA->id]);
        $deptB = Department::factory()->create(['municipality_id' => $munB->id]);
        $cat = AssetCategory::firstOrFail();

        Asset::factory()->create(['asset_code' => 'MUNA-01', 'municipality_id' => $munA->id, 'ward_id' => $wardA->id, 'department_id' => $deptA->id, 'category_id' => $cat->id]);
        Asset::factory()->create(['asset_code' => 'MUNB-01', 'municipality_id' => $munB->id, 'ward_id' => $wardB->id, 'department_id' => $deptB->id, 'category_id' => $cat->id]);

        $adminA = $this->createUser(RoleSlug::MUNICIPAL_ADMIN, $munA);

        $response = $this->actingAs($adminA)
            ->withSession(['mfa_verified' => true])
            ->getJson(route('infrastructure.gis.assets'));

        $response->assertOk()
            ->assertJsonCount(1, 'assets')
            ->assertJsonPath('assets.0.asset_code', 'MUNA-01');
    }
}
