<?php

namespace App\Http\Controllers\Incidents;

use App\Http\Controllers\Controller;
use App\Models\DuplicateCandidate;
use App\Models\Incident;
use App\Services\DuplicateDetectionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DuplicateReviewController extends Controller
{
    public function __construct(
        private readonly DuplicateDetectionService $duplicateService,
    ) {}

    public function index(Request $request): View
    {
        if (! $request->user()->isSuperAdmin() && ! $request->user()->hasPermission('incident.review_duplicates')) {
            abort(403);
        }

        $query = DuplicateCandidate::query()
            ->with([
                'incident:id,reference_code,title,status,municipality_id',
                'candidateIncident:id,reference_code,title,status',
                'reviewer:id,name',
            ])
            ->when(! $request->user()->isSuperAdmin(), fn ($q) => $q->where('municipality_id', $request->user()->municipality_id))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->orderByDesc('total_score');

        $candidates = $query->paginate(15)->withQueryString();

        return view('incidents.duplicates.index', compact('candidates'));
    }

    public function show(Request $request, DuplicateCandidate $candidate): View
    {
        $incident = Incident::findOrFail($candidate->incident_id);
        $this->authorize('reviewDuplicates', $incident);

        $candidate->load([
            'incident.category',
            'incident.ward',
            'incident.evidence',
            'candidateIncident.category',
            'candidateIncident.ward',
            'candidateIncident.evidence',
            'reviews.reviewer:id,name',
        ]);

        return view('incidents.duplicates.show', compact('candidate'));
    }

    public function review(Request $request, DuplicateCandidate $candidate): RedirectResponse
    {
        $incident = Incident::findOrFail($candidate->incident_id);
        $this->authorize('reviewDuplicates', $incident);

        $validated = $request->validate([
            'decision' => ['required', 'in:independent,possible_duplicate,confirmed_duplicate,linked_related'],
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        try {
            $this->duplicateService->reviewCandidate(
                reviewer: $request->user(),
                candidate: $candidate,
                decision: $validated['decision'],
                reason: $validated['reason'],
            );
        } catch (\DomainException $e) {
            return back()->withErrors(['decision' => $e->getMessage()]);
        }

        return redirect()
            ->route('staff.duplicates.show', $candidate)
            ->with('status', 'Duplicate review decision recorded.');
    }
}
