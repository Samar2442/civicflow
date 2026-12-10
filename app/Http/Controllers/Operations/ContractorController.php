<?php

namespace App\Http\Controllers\Operations;

use App\Enums\ContractorVerificationStatus;
use App\Http\Controllers\Controller;
use App\Models\Contractor;
use App\Models\Municipality;
use App\Models\User;
use App\Services\ContractorPerformanceService;
use App\Services\ContractorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ContractorController extends Controller
{
    public function __construct(
        private readonly ContractorService $contractorService,
        private readonly ContractorPerformanceService $performanceService,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Contractor::class);

        $user = $request->user();
        $contractors = Contractor::with('performance')
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where('municipality_id', $user->municipality_id))
            ->latest()
            ->paginate(15);

        return view('operations.contractors.index', compact('contractors'));
    }

    public function create(Request $request): View
    {
        $this->authorize('manage', Contractor::class);

        $user = $request->user();
        $municipalities = $user->isSuperAdmin()
            ? Municipality::where('is_active', true)->orderBy('name')->get()
            : Municipality::where('id', $user->municipality_id)->get();

        $contractorUsers = User::when(! $user->isSuperAdmin(), fn ($q) => $q->where('municipality_id', $user->municipality_id))
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        return view('operations.contractors.create', compact('municipalities', 'contractorUsers'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('manage', Contractor::class);

        $validated = $request->validate([
            'municipality_id' => ['required', 'integer', 'exists:municipalities,id'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'business_name' => ['required', 'string', 'max:255'],
            'contact_person' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'registration_number' => ['required', 'string', 'max:64', 'unique:contractors,registration_number'],
            'contract_start_date' => ['nullable', 'date'],
            'contract_expiry_date' => ['nullable', 'date', 'after_or_equal:contract_start_date'],
        ]);

        if (! $request->user()->isSuperAdmin()) {
            $validated['municipality_id'] = $request->user()->municipality_id;
        }

        $contractor = $this->contractorService->register($request->user(), $validated);

        return redirect()
            ->route('operations.contractors.show', $contractor)
            ->with('status', "Contractor {$contractor->business_name} registered.");
    }

    public function show(Contractor $contractor): View
    {
        $this->authorize('view', $contractor);

        $contractor->load([
            'municipality',
            'performance',
            'performanceHistory',
            'workOrders' => fn ($q) => $q->latest()->limit(15),
        ]);

        return view('operations.contractors.show', [
            'contractor' => $contractor,
            'verificationStatuses' => ContractorVerificationStatus::cases(),
        ]);
    }

    public function verify(Request $request, Contractor $contractor): RedirectResponse
    {
        $this->authorize('verify', $contractor);

        $validated = $request->validate([
            'verification_status' => ['required', Rule::enum(ContractorVerificationStatus::class)],
            'verification_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->contractorService->updateVerification(
            admin: $request->user(),
            contractor: $contractor,
            status: ContractorVerificationStatus::from($validated['verification_status']),
            notes: $validated['verification_notes'] ?? null,
        );

        return back()->with('status', 'Contractor verification status updated.');
    }

    public function recalculatePerformance(Contractor $contractor): RedirectResponse
    {
        $this->authorize('view', $contractor);

        $this->performanceService->recalculate($contractor);

        return back()->with('status', 'Contractor performance scorecard recalculated.');
    }
}
