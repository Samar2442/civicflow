<?php

namespace Tests\Feature;

use App\Enums\IncidentStatus;
use App\Enums\RoleSlug;
use App\Models\DuplicateCandidate;
use App\Models\ImagePerceptualHash;
use App\Models\Incident;
use App\Models\IncidentCategory;
use App\Models\IncidentEvidence;
use App\Models\IncidentReport;
use App\Models\Municipality;
use App\Models\Role;
use App\Models\User;
use App\Models\Ward;
use App\Services\DuplicateDetectionService;
use Database\Seeders\IncidentCategorySeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase4DuplicateDetectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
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

    public function test_same_location_and_category_creates_strong_duplicate_candidate_while_different_category_does_not(): void
    {
        $mun = Municipality::factory()->create();
        $ward = Ward::factory()->create(['municipality_id' => $mun->id]);
        $citizen = $this->createUser(RoleSlug::CITIZEN, $mun);

        $potholeCat = IncidentCategory::where('slug', 'potholes')->firstOrFail();
        $lightCat = IncidentCategory::where('slug', 'broken-streetlights')->firstOrFail();

        $existing = Incident::factory()->create([
            'municipality_id' => $mun->id,
            'ward_id' => $ward->id,
            'category_id' => $potholeCat->id,
            'reporter_id' => $citizen->id,
            'title' => 'Deep pothole near Elm St crosswalk',
            'description' => 'Dangerous deep pothole damaging cars on Elm St.',
            'latitude' => 40.7128000,
            'longitude' => -74.0060000,
            'status' => IncidentStatus::SUBMITTED,
        ]);

        // Incoming same category & ~5m away
        $incomingSame = Incident::factory()->create([
            'municipality_id' => $mun->id,
            'ward_id' => $ward->id,
            'category_id' => $potholeCat->id,
            'reporter_id' => $citizen->id,
            'title' => 'Deep pothole at Elm St crossing',
            'description' => 'Large pothole on Elm St near crosswalk.',
            'latitude' => 40.7128300,
            'longitude' => -74.0060200,
            'status' => IncidentStatus::SUBMITTED,
        ]);

        // Incoming different category at exact same location
        $incomingDiffCat = Incident::factory()->create([
            'municipality_id' => $mun->id,
            'ward_id' => $ward->id,
            'category_id' => $lightCat->id,
            'reporter_id' => $citizen->id,
            'title' => 'Streetlight pole lamp burned out',
            'description' => 'Dark intersection at night due to failed LED lamp.',
            'latitude' => 40.7128000,
            'longitude' => -74.0060000,
            'status' => IncidentStatus::SUBMITTED,
        ]);

        $service = app(DuplicateDetectionService::class);
        $sameMatches = $service->detectForIncident($incomingSame);
        $diffMatches = $service->detectForIncident($incomingDiffCat);

        $this->assertCount(1, $sameMatches);
        $this->assertGreaterThanOrEqual(60.0, (float) $sameMatches->first()->total_score);
        $this->assertCount(0, $diffMatches);
    }

    public function test_image_perceptual_hash_boosts_score_and_time_window_filters_old_incidents(): void
    {
        $mun = Municipality::factory()->create();
        $ward = Ward::factory()->create(['municipality_id' => $mun->id]);
        $citizen = $this->createUser(RoleSlug::CITIZEN, $mun);
        $cat = IncidentCategory::where('slug', 'potholes')->firstOrFail();

        $oldIncident = Incident::factory()->create([
            'municipality_id' => $mun->id,
            'ward_id' => $ward->id,
            'category_id' => $cat->id,
            'reporter_id' => $citizen->id,
            'latitude' => 40.7128000,
            'longitude' => -74.0060000,
            'created_at' => now()->subHours($cat->duplicate_window_hours + 24),
        ]);

        $recent = Incident::factory()->create([
            'municipality_id' => $mun->id,
            'ward_id' => $ward->id,
            'category_id' => $cat->id,
            'reporter_id' => $citizen->id,
            'title' => 'Pothole near Central',
            'description' => 'Road surface broken near Central.',
            'latitude' => 40.7128000,
            'longitude' => -74.0060000,
        ]);

        $ev1 = IncidentEvidence::create([
            'incident_id' => $recent->id,
            'municipality_id' => $mun->id,
            'uploaded_by' => $citizen->id,
            'disk' => 'local',
            'path' => 'a.jpg',
            'original_name' => 'a.jpg',
            'mime_type' => 'image/jpeg',
            'extension' => 'jpg',
            'size_bytes' => 100,
        ]);
        ImagePerceptualHash::create([
            'incident_evidence_id' => $ev1->id,
            'incident_id' => $recent->id,
            'hash_hex' => 'a1b2c3d4e5f60718',
            'is_generic_warning' => false,
        ]);

        $incoming = Incident::factory()->create([
            'municipality_id' => $mun->id,
            'ward_id' => $ward->id,
            'category_id' => $cat->id,
            'reporter_id' => $citizen->id,
            'title' => 'Pothole near Central',
            'description' => 'Road surface broken near Central.',
            'latitude' => 40.7128000,
            'longitude' => -74.0060000,
        ]);

        $ev2 = IncidentEvidence::create([
            'incident_id' => $incoming->id,
            'municipality_id' => $mun->id,
            'uploaded_by' => $citizen->id,
            'disk' => 'local',
            'path' => 'b.jpg',
            'original_name' => 'b.jpg',
            'mime_type' => 'image/jpeg',
            'extension' => 'jpg',
            'size_bytes' => 100,
        ]);
        ImagePerceptualHash::create([
            'incident_evidence_id' => $ev2->id,
            'incident_id' => $incoming->id,
            'hash_hex' => 'a1b2c3d4e5f60718',
            'is_generic_warning' => false,
        ]);

        $matches = app(DuplicateDetectionService::class)->detectForIncident($incoming);

        // Old incident outside time window is excluded; recent incident matches with 100 image score
        $this->assertFalse($matches->contains('candidate_incident_id', $oldIncident->id));
        $match = $matches->firstWhere('candidate_incident_id', $recent->id);
        $this->assertNotNull($match);
        $this->assertEquals(100.0, (float) $match->image_score);
    }

    public function test_manual_duplicate_confirmation_preserves_reports_and_prevents_cycles(): void
    {
        $mun = Municipality::factory()->create();
        $ward = Ward::factory()->create(['municipality_id' => $mun->id]);
        $citizen = $this->createUser(RoleSlug::CITIZEN, $mun);
        $admin = $this->createUser(RoleSlug::MUNICIPAL_ADMIN, $mun);
        $cat = IncidentCategory::firstOrFail();

        $canonical = Incident::factory()->create([
            'municipality_id' => $mun->id,
            'ward_id' => $ward->id,
            'category_id' => $cat->id,
            'reporter_id' => $citizen->id,
        ]);

        $duplicate = Incident::factory()->create([
            'municipality_id' => $mun->id,
            'ward_id' => $ward->id,
            'category_id' => $cat->id,
            'reporter_id' => $citizen->id,
        ]);

        IncidentReport::create([
            'incident_id' => $duplicate->id,
            'citizen_id' => $citizen->id,
            'title' => $duplicate->title,
            'description' => $duplicate->description,
            'latitude' => $duplicate->latitude,
            'longitude' => $duplicate->longitude,
            'is_primary' => true,
        ]);

        $candidate = DuplicateCandidate::create([
            'municipality_id' => $mun->id,
            'incident_id' => $duplicate->id,
            'candidate_incident_id' => $canonical->id,
            'total_score' => 85.00,
            'confidence_band' => 'very_strong',
            'geo_score' => 100,
            'category_score' => 100,
            'text_score' => 80,
            'image_score' => 0,
            'time_score' => 95,
            'distance_meters' => 5.0,
            'status' => 'pending',
        ]);

        // Citizen cannot review duplicates
        $this->actingAs($citizen)->withSession(['mfa_verified' => true])
            ->post(route('staff.duplicates.review', $candidate), [
                'decision' => 'confirmed_duplicate',
                'reason' => 'Unauthorized',
            ])
            ->assertForbidden();

        // Admin confirms duplicate
        $this->actingAs($admin)->withSession(['mfa_verified' => true])
            ->post(route('staff.duplicates.review', $candidate), [
                'decision' => 'confirmed_duplicate',
                'reason' => 'Same physical pothole verified via GIS and photos.',
            ])
            ->assertRedirect();

        $duplicate->refresh();
        $this->assertTrue($duplicate->is_duplicate);
        $this->assertSame($canonical->id, $duplicate->canonical_incident_id);
        // Original report preserved
        $this->assertDatabaseHas('incident_reports', ['incident_id' => $duplicate->id]);

        // Cycle prevention: linking canonical -> duplicate must fail
        $reverseCandidate = DuplicateCandidate::create([
            'municipality_id' => $mun->id,
            'incident_id' => $canonical->id,
            'candidate_incident_id' => $duplicate->id,
            'total_score' => 85.00,
            'confidence_band' => 'very_strong',
            'status' => 'pending',
        ]);

        $this->expectException(\DomainException::class);
        app(DuplicateDetectionService::class)->reviewCandidate(
            $admin,
            $reverseCandidate,
            'confirmed_duplicate',
            'Attempt cycle'
        );
    }
}
