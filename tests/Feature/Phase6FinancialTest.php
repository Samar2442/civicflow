<?php

namespace Tests\Feature;

use App\Enums\BudgetStatus;
use App\Enums\PaymentStatus;
use App\Enums\RoleSlug;
use App\Models\Budget;
use App\Models\BudgetCategory;
use App\Models\Department;
use App\Models\Expenditure;
use App\Models\Incident;
use App\Models\IncidentCategory;
use App\Models\Municipality;
use App\Models\Role;
use App\Models\User;
use App\Models\Ward;
use App\Models\WorkOrder;
use App\Services\BudgetLedgerService;
use Database\Seeders\BudgetCategorySeeder;
use Database\Seeders\IncidentCategorySeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase6FinancialTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(BudgetCategorySeeder::class);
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

    public function test_budget_ledger_reservation_idempotency_and_negative_balance_prevention(): void
    {
        $mun = Municipality::factory()->create();
        $ward = Ward::factory()->create(['municipality_id' => $mun->id]);
        $dept = Department::factory()->create(['municipality_id' => $mun->id]);
        $cat = BudgetCategory::firstOrFail();

        $deptHead = $this->createUser(RoleSlug::DEPARTMENT_HEAD, $mun, $dept);
        $admin = $this->createUser(RoleSlug::MUNICIPAL_ADMIN, $mun);
        $citizen = $this->createUser(RoleSlug::CITIZEN, $mun);

        // Admin creates budget -> cannot approve own budget
        $this->actingAs($admin)->withSession(['mfa_verified' => true])
            ->post(route('finance.budgets.store'), [
                'municipality_id' => $mun->id,
                'department_id' => $dept->id,
                'category_id' => $cat->id,
                'fiscal_year' => 2026,
                'title' => 'FY2026 Road Maintenance',
                'approved_amount' => 10000.00,
            ])->assertRedirect();

        $budget = Budget::firstOrFail();

        $this->actingAs($admin)->withSession(['mfa_verified' => true])
            ->post(route('finance.budgets.approve', $budget), ['approved' => '1'])
            ->assertForbidden();

        // Super Admin approves budget
        $superAdmin = $this->createUser(RoleSlug::SUPER_ADMIN, $mun);
        $this->actingAs($superAdmin)->withSession(['mfa_verified' => true])
            ->post(route('finance.budgets.approve', $budget), ['approved' => '1'])
            ->assertRedirect();

        $this->assertSame(BudgetStatus::APPROVED, $budget->fresh()->status);

        $incident = Incident::factory()->create([
            'municipality_id' => $mun->id,
            'ward_id' => $ward->id,
            'category_id' => IncidentCategory::firstOrFail()->id,
            'reporter_id' => $citizen->id,
        ]);

        $wo = WorkOrder::create([
            'reference_code' => 'WO-2026-FIN001',
            'incident_id' => $incident->id,
            'municipality_id' => $mun->id,
            'ward_id' => $ward->id,
            'department_id' => $dept->id,
            'created_by' => $deptHead->id,
            'title' => 'Road Patch',
            'description' => 'Patching',
            'estimated_cost_cents' => 600000,
        ]);

        $ledger = app(BudgetLedgerService::class);
        // Reserve $6,000 (600,000 cents) twice with same idempotency key -> only reserved once
        $ledger->reserveForWorkOrder($admin, $budget, $wo, 600000, 'idem-wo-1');
        $ledger->reserveForWorkOrder($admin, $budget, $wo, 600000, 'idem-wo-1');

        $this->assertSame(600000, $budget->fresh()->reserved_amount_cents);
        $this->assertSame(400000, $budget->fresh()->remainingBalanceCents());

        // Over-reservation ($5,000 > $4,000 remaining) must throw DomainException
        $this->expectException(\DomainException::class);
        $ledger->reserveForWorkOrder($admin, $budget, $wo, 500000, 'idem-wo-over');
    }

    public function test_expenditure_approval_role_boundaries_and_municipality_isolation(): void
    {
        $munA = Municipality::factory()->create();
        $munB = Municipality::factory()->create();
        $deptA = Department::factory()->create(['municipality_id' => $munA->id]);
        $cat = BudgetCategory::firstOrFail();

        $deptHeadA = $this->createUser(RoleSlug::DEPARTMENT_HEAD, $munA, $deptA);
        $adminA = $this->createUser(RoleSlug::MUNICIPAL_ADMIN, $munA);
        $adminB = $this->createUser(RoleSlug::MUNICIPAL_ADMIN, $munB);
        $officerA = $this->createUser(RoleSlug::FIELD_OFFICER, $munA, $deptA);
        $auditorA = $this->createUser(RoleSlug::AUDITOR, $munA);

        $budget = Budget::create([
            'municipality_id' => $munA->id,
            'department_id' => $deptA->id,
            'category_id' => $cat->id,
            'fiscal_year' => 2026,
            'title' => 'Dept A Budget',
            'approved_amount_cents' => 500000,
            'allocated_amount_cents' => 500000,
            'status' => BudgetStatus::APPROVED->value,
            'created_by' => $adminA->id,
        ]);

        // Auditor is read-only (cannot create expenditure)
        $this->actingAs($auditorA)->withSession(['mfa_verified' => true])
            ->post(route('finance.expenditures.store'), [
                'budget_id' => $budget->id,
                'expense_category' => 'Materials',
                'description' => 'Asphalt bags',
                'amount' => 500,
            ])->assertForbidden();

        // Dept Head submits expenditure
        $this->actingAs($deptHeadA)->withSession(['mfa_verified' => true])
            ->post(route('finance.expenditures.store'), [
                'budget_id' => $budget->id,
                'expense_category' => 'Materials',
                'description' => 'Asphalt bags',
                'amount' => 500.00,
                'invoice_reference' => 'INV-PRIVATE-999',
            ])->assertRedirect();

        $exp = Expenditure::firstOrFail();

        // Field Officer cannot approve expenditure
        $this->actingAs($officerA)->withSession(['mfa_verified' => true])
            ->post(route('finance.expenditures.approve', $exp), ['approved' => '1'])
            ->assertForbidden();

        // Cross-municipality Admin B cannot approve
        $this->actingAs($adminB)->withSession(['mfa_verified' => true])
            ->post(route('finance.expenditures.approve', $exp), ['approved' => '1'])
            ->assertForbidden();

        // Admin A approves and marks paid
        $this->actingAs($adminA)->withSession(['mfa_verified' => true])
            ->post(route('finance.expenditures.approve', $exp), ['approved' => '1'])
            ->assertRedirect();
        $this->actingAs($adminA)->withSession(['mfa_verified' => true])
            ->post(route('finance.expenditures.pay', $exp))
            ->assertRedirect();

        $this->assertSame(PaymentStatus::PAID, $exp->fresh()->payment_status);
        $this->assertSame(50000, $budget->fresh()->spent_amount_cents);

        // Public transparency page shows transaction_ref but NEVER private invoice_reference
        $this->get(route('public.transparency'))
            ->assertOk()
            ->assertSee($exp->transaction_ref)
            ->assertDontSee('INV-PRIVATE-999');
    }
}
