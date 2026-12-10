<?php

namespace App\Http\Controllers\Finance;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Budget;
use App\Models\BudgetCategory;
use App\Models\Contractor;
use App\Models\Department;
use App\Models\Expenditure;
use App\Models\Municipality;
use App\Models\WorkOrder;
use App\Services\BudgetLedgerService;
use App\Services\ExpenditureService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FinanceController extends Controller
{
    public function __construct(
        private readonly BudgetLedgerService $ledgerService,
        private readonly ExpenditureService $expenditureService,
    ) {}

    public function dashboard(Request $request): View
    {
        $this->authorize('viewAny', Budget::class);

        $user = $request->user();
        $budgetQuery = Budget::with(['department:id,name', 'category:id,name'])
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where('municipality_id', $user->municipality_id))
            ->when($request->filled('fiscal_year'), fn ($q) => $q->where('fiscal_year', $request->integer('fiscal_year')))
            ->when($request->filled('department_id'), fn ($q) => $q->where('department_id', $request->integer('department_id')));

        $budgets = (clone $budgetQuery)->get();
        $totals = [
            'approved' => $budgets->sum('approved_amount_cents'),
            'reserved' => $budgets->sum('reserved_amount_cents'),
            'committed' => $budgets->sum('committed_amount_cents'),
            'spent' => $budgets->sum('spent_amount_cents'),
        ];
        $totals['remaining'] = $totals['approved'] - $totals['reserved'] - $totals['committed'] - $totals['spent'];

        $recentExpenditures = Expenditure::with(['department:id,name', 'contractor:id,business_name'])
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where('municipality_id', $user->municipality_id))
            ->latest()
            ->limit(10)
            ->get();

        $departments = Department::when(! $user->isSuperAdmin(), fn ($q) => $q->where('municipality_id', $user->municipality_id))
            ->orderBy('name')
            ->get();

        return view('finance.dashboard', compact('totals', 'budgets', 'recentExpenditures', 'departments'));
    }

    public function budgets(Request $request): View
    {
        $this->authorize('viewAny', Budget::class);

        $user = $request->user();
        $budgets = Budget::with(['department:id,name', 'category:id,name', 'municipality:id,name'])
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where('municipality_id', $user->municipality_id))
            ->latest()
            ->paginate(15);

        $departments = Department::when(! $user->isSuperAdmin(), fn ($q) => $q->where('municipality_id', $user->municipality_id))->get();
        $categories = BudgetCategory::where('is_active', true)->orderBy('name')->get();
        $municipalities = $user->isSuperAdmin()
            ? Municipality::where('is_active', true)->get()
            : Municipality::where('id', $user->municipality_id)->get();

        return view('finance.budgets', compact('budgets', 'departments', 'categories', 'municipalities'));
    }

    public function storeBudget(Request $request): RedirectResponse
    {
        $this->authorize('manage', Budget::class);

        $validated = $request->validate([
            'municipality_id' => ['required', 'integer', 'exists:municipalities,id'],
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'category_id' => ['required', 'integer', 'exists:budget_categories,id'],
            'fiscal_year' => ['required', 'integer', 'min:2024', 'max:2100'],
            'title' => ['required', 'string', 'max:255'],
            'approved_amount' => ['required', 'numeric', 'min:1'],
        ]);

        if (! $request->user()->isSuperAdmin()) {
            $validated['municipality_id'] = $request->user()->municipality_id;
        }

        $this->ledgerService->createBudget($request->user(), $validated);

        return back()->with('status', 'Budget submitted for approval.');
    }

    public function approveBudget(Request $request, Budget $budget): RedirectResponse
    {
        $this->authorize('approve', $budget);

        $validated = $request->validate([
            'approved' => ['required', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $this->ledgerService->approveBudget($request->user(), $budget, (bool) $validated['approved'], $validated['notes'] ?? null);
        } catch (\DomainException $e) {
            return back()->withErrors(['budget' => $e->getMessage()]);
        }

        return back()->with('status', 'Budget decision recorded.');
    }

    public function expenditures(Request $request): View
    {
        $this->authorize('viewAny', Expenditure::class);

        $user = $request->user();
        $expenditures = Expenditure::with(['budget:id,title', 'department:id,name', 'contractor:id,business_name', 'workOrder:id,reference_code'])
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where('municipality_id', $user->municipality_id))
            ->when($request->filled('payment_status'), fn ($q) => $q->where('payment_status', $request->string('payment_status')->toString()))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $budgets = Budget::when(! $user->isSuperAdmin(), fn ($q) => $q->where('municipality_id', $user->municipality_id))->get();
        $workOrders = WorkOrder::when(! $user->isSuperAdmin(), fn ($q) => $q->where('municipality_id', $user->municipality_id))->latest()->limit(50)->get();
        $contractors = Contractor::when(! $user->isSuperAdmin(), fn ($q) => $q->where('municipality_id', $user->municipality_id))->get();

        return view('finance.expenditures', [
            'expenditures' => $expenditures,
            'budgets' => $budgets,
            'workOrders' => $workOrders,
            'contractors' => $contractors,
            'paymentStatuses' => PaymentStatus::cases(),
        ]);
    }

    public function storeExpenditure(Request $request): RedirectResponse
    {
        $this->authorize('create', Expenditure::class);

        $validated = $request->validate([
            'budget_id' => ['required', 'integer', 'exists:budgets,id'],
            'work_order_id' => ['nullable', 'integer', 'exists:work_orders,id'],
            'contractor_id' => ['nullable', 'integer', 'exists:contractors,id'],
            'expense_category' => ['required', 'string', 'max:64'],
            'description' => ['required', 'string', 'max:2000'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'invoice_reference' => ['nullable', 'string', 'max:64'],
            'transaction_date' => ['nullable', 'date'],
        ]);

        $budget = Budget::findOrFail($validated['budget_id']);
        if (! $request->user()->isSuperAdmin() && (int) $budget->municipality_id !== (int) $request->user()->municipality_id) {
            abort(403);
        }

        $this->expenditureService->submit($request->user(), $validated);

        return back()->with('status', 'Expenditure submitted for financial approval.');
    }

    public function approveExpenditure(Request $request, Expenditure $expenditure): RedirectResponse
    {
        $this->authorize('approve', $expenditure);

        $validated = $request->validate([
            'approved' => ['required', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $this->expenditureService->approveOrReject($request->user(), $expenditure, (bool) $validated['approved'], $validated['notes'] ?? null);
        } catch (\DomainException $e) {
            return back()->withErrors(['expenditure' => $e->getMessage()]);
        }

        return back()->with('status', 'Expenditure approval decision recorded.');
    }

    public function markPaid(Request $request, Expenditure $expenditure): RedirectResponse
    {
        $this->authorize('approve', $expenditure);

        try {
            $this->expenditureService->markPaid($request->user(), $expenditure);
        } catch (\DomainException $e) {
            return back()->withErrors(['expenditure' => $e->getMessage()]);
        }

        return back()->with('status', 'Expenditure marked as paid.');
    }

    public function publicTransparency(): View
    {
        // Public transparency summary: strictly redacted (no invoices, no bank details, no internal notes)
        $summaries = Expenditure::with(['department:id,name', 'workOrder:id,reference_code,title'])
            ->where('is_public_summary', true)
            ->whereIn('payment_status', [PaymentStatus::APPROVED->value, PaymentStatus::PAID->value])
            ->select(['id', 'transaction_ref', 'department_id', 'work_order_id', 'expense_category', 'amount_cents', 'transaction_date', 'payment_status'])
            ->latest('transaction_date')
            ->paginate(20);

        return view('finance.public-transparency', compact('summaries'));
    }
}
