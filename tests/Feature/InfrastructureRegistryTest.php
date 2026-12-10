<?php

namespace Tests\Feature;

use App\Enums\AssetCondition;
use App\Enums\AssetDocumentType;
use App\Enums\AssetStatus;
use App\Enums\RoleSlug;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\Department;
use App\Models\Municipality;
use App\Models\Role;
use App\Models\User;
use App\Models\Ward;
use Database\Seeders\AssetCategorySeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InfrastructureRegistryTest extends TestCase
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

    public function test_asset_creation_editing_and_archival_lifecycle(): void
    {
        $mun = Municipality::factory()->create(['code' => 'MET']);
        $ward = Ward::factory()->create(['municipality_id' => $mun->id]);
        $dept = Department::factory()->create(['municipality_id' => $mun->id]);
        $category = AssetCategory::firstOrFail();
        $admin = $this->createUser(RoleSlug::MUNICIPAL_ADMIN, $mun);

        // 1. Create
        $response = $this->actingAs($admin)
            ->withSession(['mfa_verified' => true])
            ->post(route('assets.store'), [
                'asset_code' => 'MET-TEST-0001',
                'municipality_id' => $mun->id,
                'ward_id' => $ward->id,
                'department_id' => $dept->id,
                'category_id' => $category->id,
                'name' => 'Central Bridge North',
                'latitude' => 40.7128,
                'longitude' => -74.0060,
                'condition' => AssetCondition::GOOD->value,
                'operational_status' => AssetStatus::OPERATIONAL->value,
                'estimated_replacement_cost' => 150000.50,
                'is_public' => true,
            ]);

        $asset = Asset::where('asset_code', 'MET-TEST-0001')->firstOrFail();
        $response->assertRedirect(route('assets.show', $asset));
        $this->assertDatabaseHas('asset_condition_histories', [
            'asset_id' => $asset->id,
            'new_condition' => AssetCondition::GOOD->value,
        ]);

        // 2. Edit (permanent asset_code cannot change)
        $this->actingAs($admin)
            ->withSession(['mfa_verified' => true])
            ->put(route('assets.update', $asset), [
                'asset_code' => 'HACKED-CODE',
                'ward_id' => $ward->id,
                'department_id' => $dept->id,
                'category_id' => $category->id,
                'name' => 'Central Bridge North Renovated',
                'latitude' => 40.7130,
                'longitude' => -74.0055,
                'condition' => AssetCondition::EXCELLENT->value,
                'operational_status' => AssetStatus::OPERATIONAL->value,
                'status_reason' => 'Deck resurfacing completed',
            ])
            ->assertRedirect(route('assets.show', $asset));

        $asset->refresh();
        $this->assertSame('MET-TEST-0001', $asset->asset_code);
        $this->assertSame('Central Bridge North Renovated', $asset->name);
        $this->assertSame(AssetCondition::EXCELLENT, $asset->condition);

        // 3. Archive
        $this->actingAs($admin)
            ->withSession(['mfa_verified' => true])
            ->delete(route('assets.archive', $asset), ['reason' => 'Decommissioned'])
            ->assertRedirect(route('assets.index'));

        $this->assertSoftDeleted('assets', ['id' => $asset->id]);
        $this->assertSame(AssetStatus::RETIRED, Asset::withTrashed()->findOrFail($asset->id)->operational_status);
    }

    public function test_duplicate_asset_code_and_invalid_coordinates_are_rejected(): void
    {
        $mun = Municipality::factory()->create();
        $ward = Ward::factory()->create(['municipality_id' => $mun->id]);
        $dept = Department::factory()->create(['municipality_id' => $mun->id]);
        $category = AssetCategory::firstOrFail();
        $admin = $this->createUser(RoleSlug::MUNICIPAL_ADMIN, $mun);

        Asset::factory()->create([
            'asset_code' => 'UNIQUE-001',
            'municipality_id' => $mun->id,
            'ward_id' => $ward->id,
            'department_id' => $dept->id,
            'category_id' => $category->id,
        ]);

        // Duplicate asset_code
        $this->actingAs($admin)
            ->withSession(['mfa_verified' => true])
            ->post(route('assets.store'), [
                'asset_code' => 'UNIQUE-001',
                'municipality_id' => $mun->id,
                'ward_id' => $ward->id,
                'department_id' => $dept->id,
                'category_id' => $category->id,
                'name' => 'Duplicate Code Asset',
                'latitude' => 40.71,
                'longitude' => -74.00,
                'condition' => AssetCondition::GOOD->value,
                'operational_status' => AssetStatus::OPERATIONAL->value,
            ])
            ->assertSessionHasErrors('asset_code');

        // Invalid coordinates
        $this->actingAs($admin)
            ->withSession(['mfa_verified' => true])
            ->post(route('assets.store'), [
                'municipality_id' => $mun->id,
                'ward_id' => $ward->id,
                'department_id' => $dept->id,
                'category_id' => $category->id,
                'name' => 'Invalid Coords Asset',
                'latitude' => 120.5,
                'longitude' => -210.0,
                'condition' => AssetCondition::GOOD->value,
                'operational_status' => AssetStatus::OPERATIONAL->value,
            ])
            ->assertSessionHasErrors(['latitude', 'longitude']);
    }

    public function test_inspection_maintenance_and_private_document_upload(): void
    {
        Storage::fake('local');

        $mun = Municipality::factory()->create();
        $ward = Ward::factory()->create(['municipality_id' => $mun->id]);
        $dept = Department::factory()->create(['municipality_id' => $mun->id]);
        $category = AssetCategory::firstOrFail();

        $admin = $this->createUser(RoleSlug::MUNICIPAL_ADMIN, $mun);
        $officer = $this->createUser(RoleSlug::FIELD_OFFICER, $mun, $dept);

        $asset = Asset::factory()->create([
            'municipality_id' => $mun->id,
            'ward_id' => $ward->id,
            'department_id' => $dept->id,
            'category_id' => $category->id,
            'condition' => AssetCondition::GOOD,
        ]);

        // Inspection creation
        $this->actingAs($officer)
            ->withSession(['mfa_verified' => true])
            ->post(route('assets.inspections.store', $asset), [
                'condition_rating' => AssetCondition::POOR->value,
                'notes' => 'Severe pavement cracking observed',
                'recommended_action' => 'Schedule resurfacing',
                'follow_up_date' => now()->addDays(14)->format('Y-m-d'),
            ])
            ->assertRedirect(route('assets.show', $asset));

        $this->assertDatabaseCount('asset_inspections', 1);
        $this->assertSame(AssetCondition::POOR, $asset->fresh()->condition);

        // Maintenance history creation
        $this->actingAs($admin)
            ->withSession(['mfa_verified' => true])
            ->post(route('assets.maintenance.store', $asset), [
                'maintenance_type' => 'Emergency Patching',
                'description' => 'Cold-mix asphalt repair',
                'started_at' => now()->format('Y-m-d'),
                'cost' => 4500.00,
            ])
            ->assertRedirect(route('assets.show', $asset));

        $this->assertDatabaseHas('asset_maintenance_histories', [
            'asset_id' => $asset->id,
            'maintenance_type' => 'Emergency Patching',
        ]);

        // Invalid upload rejected
        $this->actingAs($admin)
            ->withSession(['mfa_verified' => true])
            ->post(route('assets.documents.store', $asset), [
                'document_type' => AssetDocumentType::BLUEPRINT->value,
                'title' => 'Malicious Script',
                'file' => UploadedFile::fake()->create('exploit.php', 10, 'application/x-php'),
            ])
            ->assertSessionHasErrors('file');

        // Valid upload stored on private disk
        $this->actingAs($admin)
            ->withSession(['mfa_verified' => true])
            ->post(route('assets.documents.store', $asset), [
                'document_type' => AssetDocumentType::BLUEPRINT->value,
                'title' => 'Bridge Blueprint',
                'file' => UploadedFile::fake()->create('blueprint.pdf', 100, 'application/pdf'),
                'is_public' => false,
            ])
            ->assertRedirect(route('assets.show', $asset));

        $this->assertDatabaseHas('asset_documents', [
            'asset_id' => $asset->id,
            'title' => 'Bridge Blueprint',
            'disk' => 'local',
        ]);
    }

    public function test_asset_registry_filtering(): void
    {
        $mun = Municipality::factory()->create();
        $ward1 = Ward::factory()->create(['municipality_id' => $mun->id, 'name' => 'Ward Alpha']);
        $ward2 = Ward::factory()->create(['municipality_id' => $mun->id, 'name' => 'Ward Beta']);
        $dept = Department::factory()->create(['municipality_id' => $mun->id]);
        $cat = AssetCategory::firstOrFail();
        $admin = $this->createUser(RoleSlug::MUNICIPAL_ADMIN, $mun);

        Asset::factory()->create([
            'municipality_id' => $mun->id,
            'ward_id' => $ward1->id,
            'department_id' => $dept->id,
            'category_id' => $cat->id,
            'name' => 'Alpha Solar Streetlight',
            'condition' => AssetCondition::CRITICAL,
        ]);

        Asset::factory()->create([
            'municipality_id' => $mun->id,
            'ward_id' => $ward2->id,
            'department_id' => $dept->id,
            'category_id' => $cat->id,
            'name' => 'Beta Park Bench',
            'condition' => AssetCondition::EXCELLENT,
        ]);

        $this->actingAs($admin)
            ->withSession(['mfa_verified' => true])
            ->get(route('assets.index', ['ward_id' => $ward1->id, 'condition' => AssetCondition::CRITICAL->value]))
            ->assertOk()
            ->assertSee('Alpha Solar Streetlight')
            ->assertDontSee('Beta Park Bench');
    }
}
