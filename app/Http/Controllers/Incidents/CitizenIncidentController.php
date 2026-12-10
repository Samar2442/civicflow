<?php

namespace App\Http\Controllers\Incidents;

use App\Enums\IncidentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Incidents\StoreEvidenceRequest;
use App\Http\Requests\Incidents\StoreFeedbackRequest;
use App\Http\Requests\Incidents\StoreIncidentRequest;
use App\Models\Asset;
use App\Models\Incident;
use App\Models\IncidentCategory;
use App\Models\Municipality;
use App\Models\Ward;
use App\Services\IncidentEvidenceService;
use App\Services\IncidentLifecycleService;
use App\Services\IncidentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CitizenIncidentController extends Controller
{
    public function __construct(
        private readonly IncidentService $incidentService,
        private readonly IncidentEvidenceService $evidenceService,
        private readonly IncidentLifecycleService $lifecycleService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $baseQuery = $this->incidentService->scopeForUser(Incident::query(), $user);

        $stats = [
            'total' => (clone $baseQuery)->count(),
            'pending' => (clone $baseQuery)->whereIn('status', [
                IncidentStatus::SUBMITTED->value,
                IncidentStatus::UNDER_VALIDATION->value,
                IncidentStatus::DUPLICATE_REVIEW->value,
            ])->count(),
            'accepted' => (clone $baseQuery)->whereIn('status', [
                IncidentStatus::ACCEPTED->value,
                IncidentStatus::ASSIGNED->value,
            ])->count(),
            'in_progress' => (clone $baseQuery)->whereIn('status', [
                IncidentStatus::INSPECTION_PENDING->value,
                IncidentStatus::WORK_ORDER_PENDING->value,
                IncidentStatus::IN_PROGRESS->value,
            ])->count(),
            'resolved' => (clone $baseQuery)->whereIn('status', [
                IncidentStatus::RESOLVED->value,
                IncidentStatus::AWAITING_CITIZEN_VERIFICATION->value,
                IncidentStatus::CLOSED->value,
            ])->count(),
            'reopened' => (clone $baseQuery)->where('status', IncidentStatus::REOPENED->value)->count(),
        ];

        $incidents = (clone $baseQuery)
            ->with(['category:id,name', 'ward:id,name', 'department:id,name'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('incidents.citizen.index', compact('stats', 'incidents'));
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Incident::class);

        $user = $request->user();
        $municipalities = $user->isSuperAdmin()
            ? Municipality::where('is_active', true)->orderBy('name')->get()
            : Municipality::where('id', $user->municipality_id)->get();

        $municipalityId = $user->municipality_id ?? $municipalities->first()?->id;
        $wards = Ward::when($municipalityId, fn ($q) => $q->where('municipality_id', $municipalityId))->orderBy('name')->get();
        $categories = IncidentCategory::where('is_active', true)->orderBy('name')->get();
        $assets = Asset::when($municipalityId, fn ($q) => $q->where('municipality_id', $municipalityId))
            ->where('is_public', true)
            ->orderBy('name')
            ->limit(200)
            ->get(['id', 'asset_code', 'name']);

        return view('incidents.citizen.create', compact('municipalities', 'wards', 'categories', 'assets'));
    }

    public function store(StoreIncidentRequest $request): RedirectResponse
    {
        $this->authorize('create', Incident::class);

        $incident = $this->incidentService->submitReport(
            citizen: $request->user(),
            data: $request->validated(),
            files: $request->file('evidence', []),
        );

        return redirect()
            ->route('citizen.incidents.show', $incident)
            ->with('status', "Incident {$incident->reference_code} submitted successfully.");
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
            'evidence',
            'statusHistory.actor:id,name',
            'feedback',
        ]);

        // Citizens NEVER see internal staff notes.
        $publicComments = $incident->comments()
            ->where('is_internal', false)
            ->with('author:id,name')
            ->get();

        return view('incidents.citizen.show', compact('incident', 'publicComments'));
    }

    public function uploadEvidence(StoreEvidenceRequest $request, Incident $incident): RedirectResponse
    {
        $this->authorize('uploadEvidence', $incident);

        foreach ($request->file('evidence', []) as $file) {
            $this->evidenceService->store($request->user(), $incident, $file);
        }

        return redirect()
            ->route('citizen.incidents.show', $incident)
            ->with('status', 'Additional evidence uploaded.');
    }

    public function submitComment(Request $request, Incident $incident): RedirectResponse
    {
        $this->authorize('view', $incident);

        $validated = $request->validate(['body' => ['required', 'string', 'min:2', 'max:2000']]);
        $this->incidentService->addComment($request->user(), $incident, $validated['body'], false);

        return back()->with('status', 'Comment posted.');
    }

    public function withdraw(Request $request, Incident $incident): RedirectResponse
    {
        $this->authorize('withdraw', $incident);

        $this->lifecycleService->transition(
            actor: $request->user(),
            incident: $incident,
            newStatus: IncidentStatus::REJECTED,
            reason: 'Withdrawn by citizen reporter',
        );

        return redirect()
            ->route('citizen.incidents.index')
            ->with('status', "Incident {$incident->reference_code} withdrawn.");
    }

    public function storeFeedback(StoreFeedbackRequest $request, Incident $incident): RedirectResponse
    {
        $this->authorize('submitFeedback', $incident);

        $this->incidentService->submitFeedback($request->user(), $incident, $request->validated());

        return redirect()
            ->route('citizen.incidents.show', $incident)
            ->with('status', 'Thank you. Your resolution verification feedback has been recorded.');
    }
}
