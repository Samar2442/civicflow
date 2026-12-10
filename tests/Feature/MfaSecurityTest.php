<?php

namespace Tests\Feature;

use App\Enums\RoleSlug;
use App\Models\Municipality;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class MfaSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_admin_can_enable_and_verify_totp_mfa(): void
    {
        $municipality = Municipality::factory()->create();
        $admin = User::factory()->create([
            'municipality_id' => $municipality->id,
            'is_active' => true,
        ]);
        $role = Role::where('slug', RoleSlug::MUNICIPAL_ADMIN->value)->firstOrFail();
        $admin->roles()->attach($role->id, ['municipality_id' => $municipality->id]);

        $this->actingAs($admin)->get(route('mfa.setup'))->assertOk();
        $secret = session('mfa_pending_secret');
        $this->assertNotEmpty($secret);

        $google2fa = new Google2FA();
        $validCode = $google2fa->getCurrentOtp($secret);

        $this->actingAs($admin)
            ->post(route('mfa.enable'), ['code' => $validCode])
            ->assertRedirect(route('dashboard'));

        $this->assertTrue($admin->fresh()->mfa_enabled);

        // Simulate new session where mfa_verified is false -> blocked from dashboard
        $this->actingAs($admin->fresh())
            ->withSession(['mfa_verified' => false])
            ->get(route('dashboard.municipal-admin'))
            ->assertRedirect(route('mfa.challenge'));

        // Verify challenge with fresh TOTP code
        $challengeCode = $google2fa->getCurrentOtp($secret);
        $this->actingAs($admin->fresh())
            ->withSession(['mfa_verified' => false])
            ->post(route('mfa.verify'), ['code' => $challengeCode])
            ->assertRedirect(route('dashboard.municipal-admin'));
    }
}
