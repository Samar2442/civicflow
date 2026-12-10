<?php

namespace App\Http\Controllers\Incidents;

use App\Enums\IncidentStatus;
use App\Enums\PriorityLevel;
use App\Http\Controllers\Controller;
use App\Http\Requests\Incidents\AssignIncidentRequest;
use App\Http\Requests\Incidents\TransitionIncidentRequest;
use App\Models\Department;
use App\Models\Incident;
use App\Models\IncidentCategory;
use App\Models\IncidentStatusHistory;
use App\Models\User;
use App\Models\Ward;
use App\Services\IncidentLifecycleService;
use App\Services\IncidentService;
use App\Services\IncidentTimelineService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StaffIncidentController extends Controller
{
    public function __construct(
        private readonly IncidentService $incidentService,
        private readonly IncidentLifecycleService $lifecycleService,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Incident::class);

        $user = $request->user();
        $query = Incident::query()
            ->with(['category:id,name', 'ward:id,name', 'department:id,name', 'reporter:id,name']);

        $this->incidentService->scopeForUser($query, $user);

        if ($request->filled('search')) {
            $term = '%' . trim($request->string('search')->toString()) . '%';
            $query->where(function ($q) use ($term) {
                $q->where('reference_code', 'like', $term)
                    ->orWhere('title', 'like', $term)
                    ->orWhere('address', 'like', $term);
            });
        }

        foreach (['category_id', 'ward_id', 'department_id', 'status', 'priority_level'] as $filter) {
            if ($request->filled($filter)) {
                $query->where($filter, $request->input($filter));
            }
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->input('date_to'));
        }

        $incidents = $query->latest()->paginate(15)->withQueryString();

        $municipalityId = $user->municipality_id;
        $categories = IncidentCategory::where('is_active', true)->orderBy('name')->get();
        $wards = Ward::when($municipalityId, fn ($q) => $q->where('municipality_id', $municipalityId))->orderBy('name')->get();
        $departments = Department::when($municipalityId, fn ($q) => $q->where('municipality_id', $municipalityId))->orderBy('name')->get();

        return view('incidents.staff.index', [
            'incidents' => $incidents,
            'categories' => $categories,
            'wards' => $wards,
            'departments' => $departments,
            'statuses' => IncidentStatus::cases(),
            'priorities' => PriorityLevel::cases(),
        ]);
    }

    public function show(Request $request, Incident $incident): View
    {
        $this->authorize('view', $incident);

        $incident->load([
            'municipality',
            'ward',
            'department',
            'category',
            'asset:id,asset_code,name',
            'reporter:id,name,email',
            'canonicalIncident:id,reference_code,title',
            'linkedDuplicates:id,reference_code,title,status',
            'evidence.uploader:id,name',
            'statusHistory.actor:id,name',
            'assignments.department:id,name',
            'assignments.assignee:id,name',
            'feedback',
        ]);

        $canViewInternal = $request->user()->can('viewInternalNotes', $incident);
        $comments = $incident->comments()
            ->when(! $canViewInternal, fn ($q) => $q->where('is_internal', false))
            ->with('author:id,name')
            ->get();

        $departments = Department::where('municipality_id', $incident->municipality_id)->orderBy('name')->get();
        $staffMembers = User::where('municipality_id', $incident->municipality_id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        $timeline = app(IncidentTimelineService::class)->buildForIncident($incident);

        return view('incidents.staff.show', compact('incident', 'comments', 'canViewInternal', 'departments', 'staffMembers', 'timeline'));
    }

    public function transition(TransitionIncidentRequest $request, Incident $incident): RedirectResponse
    {
        $this->authorize('validate', $incident);

        $targetStatus = IncidentStatus::from($request->string('status')->toString());

        try {
            $this->lifecycleService->transition(
                actor: $request->user(),
                incident: $incident,
                newStatus: $targetStatus,
                reason: $request->input('reason'),
                notes: $request->input('notes'),
            );
        } catch (\DomainException $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        return back()->with('status', "Incident status updated to {$targetStatus->label()}.");
    }

    public function assign(AssignIncidentRequest $request, Incident $incident): RedirectResponse
    {
        $this->authorize('assign', $incident);

        $this->incidentService->assignDepartment(
            actor: $request->user(),
            incident: $incident,
            departmentId: $request->integer('department_id'),
            assignedToUserId: $request->filled('assigned_to') ? $request->integer('assigned_to') : null,
            notes: $request->input('notes'),
        );

        return back()->with('status', 'Incident assigned to department.');
    }

    public function storeComment(Request $request, Incident $incident): RedirectResponse
    {
        $this->authorize('view', $incident);

        $validated = $request->validate([
            'body' => ['required', 'string', 'min:2', 'max:3000'],
            'is_internal' => ['nullable', 'boolean'],
        ]);

        $isInternal = (bool) ($validated['is_internal'] ?? false);
        if ($isInternal) {
            $this->authorize('addInternalNote', $incident);
        }

        $this->incidentService->addComment($request->user(), $incident, $validated['body'], $isInternal);

        return back()->with('status', $isInternal ? 'Internal staff note recorded.' : 'Public update posted.');
    }

    public function map(Request $request): View
    {
        $this->authorize('viewAny', Incident::class);

        $query = Incident::query()
            ->with(['category:id,name', 'ward:id,name'])
            ->select(['id', 'reference_code', 'title', 'category_id', 'ward_id', 'status', 'priority_level', 'risk_score', 'latitude', 'longitude']);

        $this->incidentService->scopeForUser($query, $request->user());
        $incidents = $query->latest()->limit(500)->get();

        return view('incidents.staff.map', compact('incidents'));
    }

    public function history(Request $request): View
    {
        $this->authorize('viewAny', Incident::class);

        $scopedIds = $this->incidentService->scopeForUser(Incident::query(), $request->user())->select('id');
        $history = IncidentStatusHistory::with(['incident:id,reference_code,title', 'actor:id,name'])
            ->whereIn('incident_id', $scopedIds)
            ->latest('recorded_at')
            ->paginate(25);

        return view('incidents.staff.history', compact('history'));
    }
}
