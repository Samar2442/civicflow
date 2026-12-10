<?php

namespace App\Http\Controllers\Operations;

use App\Enums\AssetCondition;
use App\Enums\InspectionStatus;
use App\Enums\RoleSlug;
use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Incident;
use App\Models\Inspection;
use App\Models\User;
use App\Services\InspectionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InspectionController extends Controller
{
    public function __construct(
        private readonly InspectionService $inspectionService,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Inspection::class);

        $query = Inspection::query()
            ->with(['incident:id,reference_code,title', 'inspector:id,name', 'department:id,name', 'ward:id,name']);
        $this->inspectionService->scopeForUser($query, $request->user());

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        $inspections = $query->latest()->paginate(15)->withQueryString();

        return view('operations.inspections.index', [
            'inspections' => $inspections,
            'statuses' => InspectionStatus::cases(),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Inspection::class);

        $user = $request->user();
        $incidents = Incident::when(! $user->isSuperAdmin(), fn ($q) => $q->where('municipality_id', $user->municipality_id))
            ->latest()
            ->limit(100)
            ->get(['id', 'reference_code', 'title']);

        $officers = User::when(! $user->isSuperAdmin(), fn ($q) => $q->where('municipality_id', $user->municipality_id))
            ->whereHas('roles', fn ($q) => $q->where('slug', RoleSlug::FIELD_OFFICER->value))
            ->orderBy('name')
            ->get(['id', 'name']);

        $departments = Department::when(! $user->isSuperAdmin(), fn ($q) => $q->where('municipality_id', $user->municipality_id))
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('operations.inspections.create', [
            'incidents' => $incidents,
            'officers' => $officers,
            'departments' => $departments,
            'selectedIncidentId' => $request->integer('incident_id') ?: null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Inspection::class);

        $validated = $request->validate([
            'incident_id' => ['required', 'integer', 'exists:incidents,id'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'inspector_id' => ['nullable', 'integer', 'exists:users,id'],
            'scheduled_at' => ['nullable', 'date'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $incident = Incident::findOrFail($validated['incident_id']);
        if (! $request->user()->isSuperAdmin() && (int) $incident->municipality_id !== (int) $request->user()->municipality_id) {
            abort(403);
        }

        $inspection = $this->inspectionService->schedule($request->user(), $incident, $validated);

        return redirect()
            ->route('operations.inspections.show', $inspection)
            ->with('status', "Inspection {$inspection->reference_code} scheduled.");
    }

    public function show(Inspection $inspection): View
    {
        $this->authorize('view', $inspection);

        $inspection->load([
            'incident',
            'asset',
            'ward',
            'department',
            'inspector:id,name',
            'reviewer:id,name',
            'evidence',
            'statusHistory.actor:id,name',
        ]);

        return view('operations.inspections.show', [
            'inspection' => $inspection,
            'conditions' => AssetCondition::cases(),
        ]);
    }

    public function submitFindings(Request $request, Inspection $inspection): RedirectResponse
    {
        $this->authorize('submit', $inspection);

        $validated = $request->validate([
            'observed_condition' => ['required', Rule::enum(AssetCondition::class)],
            'safety_assessment' => ['required', 'string', 'max:3000'],
            'damage_severity' => ['required', 'in:low,moderate,high,critical'],
            'description' => ['required', 'string', 'max:5000'],
            'recommended_action' => ['required', 'string', 'max:3000'],
            'estimated_repair_cost' => ['nullable', 'numeric', 'min:0'],
            'follow_up_required' => ['nullable', 'boolean'],
            'evidence.*' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:10240'],
        ]);

        try {
            $this->inspectionService->submitFindings(
                inspector: $request->user(),
                inspection: $inspection,
                data: $validated,
                files: $request->file('evidence', []),
            );
        } catch (\DomainException $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        return back()->with('status', 'Inspection findings submitted for review.');
    }

    public function review(Request $request, Inspection $inspection): RedirectResponse
    {
        $this->authorize('review', $inspection);

        $validated = $request->validate([
            'decision' => ['required', 'in:approved,rejected,reinspection_required'],
            'review_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $this->inspectionService->review(
                reviewer: $request->user(),
                inspection: $inspection,
                decision: InspectionStatus::from($validated['decision']),
                notes: $validated['review_notes'] ?? null,
            );
        } catch (\DomainException $e) {
            return back()->withErrors(['decision' => $e->getMessage()]);
        }

        return back()->with('status', 'Inspection review recorded.');
    }
}
