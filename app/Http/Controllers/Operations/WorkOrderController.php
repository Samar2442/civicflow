<?php

namespace App\Http\Controllers\Operations;

use App\Enums\ContractorVerificationStatus;
use App\Enums\PriorityLevel;
use App\Enums\WorkOrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Contractor;
use App\Models\Department;
use App\Models\Incident;
use App\Models\Inspection;
use App\Models\WorkOrder;
use App\Services\WorkOrderLifecycleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WorkOrderController extends Controller
{
    public function __construct(
        private readonly WorkOrderLifecycleService $workOrderService,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', WorkOrder::class);

        $query = WorkOrder::query()
            ->with(['incident:id,reference_code', 'department:id,name', 'contractor:id,business_name']);
        $this->workOrderService->scopeForUser($query, $request->user());

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        $workOrders = $query->latest()->paginate(15)->withQueryString();

        return view('operations.work_orders.index', [
            'workOrders' => $workOrders,
            'statuses' => WorkOrderStatus::cases(),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', WorkOrder::class);

        $user = $request->user();
        $incidents = Incident::when(! $user->isSuperAdmin(), fn ($q) => $q->where('municipality_id', $user->municipality_id))
            ->latest()
            ->limit(100)
            ->get(['id', 'reference_code', 'title']);
        $inspections = Inspection::when(! $user->isSuperAdmin(), fn ($q) => $q->where('municipality_id', $user->municipality_id))
            ->latest()
            ->limit(100)
            ->get(['id', 'reference_code']);
        $departments = Department::when(! $user->isSuperAdmin(), fn ($q) => $q->where('municipality_id', $user->municipality_id))
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('operations.work_orders.create', [
            'incidents' => $incidents,
            'inspections' => $inspections,
            'departments' => $departments,
            'priorities' => PriorityLevel::cases(),
            'selectedIncidentId' => $request->integer('incident_id') ?: null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', WorkOrder::class);

        $validated = $request->validate([
            'incident_id' => ['required', 'integer', 'exists:incidents,id'],
            'inspection_id' => ['nullable', 'integer', 'exists:inspections,id'],
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'scope_of_work' => ['nullable', 'string', 'max:5000'],
            'priority' => ['required', Rule::enum(PriorityLevel::class)],
            'estimated_cost' => ['required', 'numeric', 'min:0'],
            'planned_start_date' => ['nullable', 'date'],
            'expected_completion_date' => ['nullable', 'date', 'after_or_equal:planned_start_date'],
            'submit_for_approval' => ['nullable', 'boolean'],
        ]);

        $incident = Incident::findOrFail($validated['incident_id']);
        if (! $request->user()->isSuperAdmin() && (int) $incident->municipality_id !== (int) $request->user()->municipality_id) {
            abort(403);
        }

        $wo = $this->workOrderService->create($request->user(), $incident, $validated);

        return redirect()
            ->route('operations.work-orders.show', $wo)
            ->with('status', "Work order {$wo->reference_code} created.");
    }

    public function show(WorkOrder $workOrder): View
    {
        $this->authorize('view', $workOrder);

        $workOrder->load([
            'incident',
            'asset',
            'inspection',
            'department',
            'contractor',
            'creator:id,name',
            'verifier:id,name',
            'approvals.approver:id,name',
            'evidence',
            'statusHistory.actor:id,name',
        ]);

        $verifiedContractors = Contractor::where('municipality_id', $workOrder->municipality_id)
            ->where('verification_status', ContractorVerificationStatus::VERIFIED->value)
            ->orderBy('business_name')
            ->get(['id', 'business_name', 'reference_code']);

        return view('operations.work_orders.show', compact('workOrder', 'verifiedContractors'));
    }

    public function approve(Request $request, WorkOrder $workOrder): RedirectResponse
    {
        $this->authorize('approve', $workOrder);

        $validated = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'approval_level' => ['nullable', 'in:department_head,municipal_admin'],
            'approved_amount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $this->workOrderService->approveOrReject(
                approver: $request->user(),
                workOrder: $workOrder,
                decision: $validated['decision'],
                approvalLevel: $validated['approval_level'] ?? 'department_head',
                approvedAmountCents: isset($validated['approved_amount'])
                    ? (int) round(((float) $validated['approved_amount']) * 100)
                    : null,
                notes: $validated['notes'] ?? null,
            );
        } catch (\DomainException $e) {
            return back()->withErrors(['decision' => $e->getMessage()]);
        }

        return back()->with('status', "Work order {$validated['decision']}.");
    }

    public function assign(Request $request, WorkOrder $workOrder): RedirectResponse
    {
        $this->authorize('assign', $workOrder);

        $validated = $request->validate([
            'contractor_id' => ['required', 'integer', 'exists:contractors,id'],
        ]);

        $contractor = Contractor::findOrFail($validated['contractor_id']);

        try {
            $this->workOrderService->assignContractor($request->user(), $workOrder, $contractor);
        } catch (\DomainException $e) {
            return back()->withErrors(['contractor_id' => $e->getMessage()]);
        }

        return back()->with('status', "Work order assigned to {$contractor->business_name}.");
    }

    public function contractorRespond(Request $request, WorkOrder $workOrder): RedirectResponse
    {
        $this->authorize('contractorAct', $workOrder);

        $validated = $request->validate([
            'accept' => ['required', 'boolean'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $this->workOrderService->contractorRespond($request->user(), $workOrder, (bool) $validated['accept'], $validated['reason'] ?? null);
        } catch (\DomainException $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        return back()->with('status', $validated['accept'] ? 'Work order accepted.' : 'Work order declined.');
    }

    public function start(Request $request, WorkOrder $workOrder): RedirectResponse
    {
        $this->authorize('contractorAct', $workOrder);

        try {
            $this->workOrderService->startWork($request->user(), $workOrder);
        } catch (\DomainException $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        return back()->with('status', 'Work order marked In Progress.');
    }

    public function uploadEvidence(Request $request, WorkOrder $workOrder): RedirectResponse
    {
        $this->authorize('contractorAct', $workOrder);

        $validated = $request->validate([
            'stage' => ['required', 'in:before,during,after,invoice,supporting'],
            'title' => ['required', 'string', 'max:255'],
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:10240'],
        ]);

        $this->workOrderService->storeEvidence(
            actor: $request->user(),
            workOrder: $workOrder,
            file: $request->file('file'),
            stage: $validated['stage'],
            title: $validated['title'],
        );

        return back()->with('status', 'Work order evidence uploaded.');
    }

    public function submitCompletion(Request $request, WorkOrder $workOrder): RedirectResponse
    {
        $this->authorize('contractorAct', $workOrder);

        $validated = $request->validate([
            'completion_notes' => ['required', 'string', 'max:5000'],
            'actual_cost' => ['nullable', 'numeric', 'min:0'],
            'contractor_declaration' => ['accepted'],
        ]);

        try {
            $this->workOrderService->submitCompletion($request->user(), $workOrder, $validated);
        } catch (\DomainException $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        return back()->with('status', 'Work submitted for municipal verification.');
    }

    public function verify(Request $request, WorkOrder $workOrder): RedirectResponse
    {
        $this->authorize('verify', $workOrder);

        $validated = $request->validate([
            'approved' => ['required', 'boolean'],
            'verification_notes' => ['required', 'string', 'max:3000'],
        ]);

        try {
            $this->workOrderService->verifyCompletion(
                officer: $request->user(),
                workOrder: $workOrder,
                approved: (bool) $validated['approved'],
                notes: $validated['verification_notes'],
            );
        } catch (\DomainException $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        return back()->with('status', $validated['approved'] ? 'Work verified and completed.' : 'Rework requested.');
    }
}
