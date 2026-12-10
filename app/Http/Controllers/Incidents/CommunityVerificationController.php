<?php

namespace App\Http\Controllers\Incidents;

use App\Enums\IncidentStatus;
use App\Http\Controllers\Controller;
use App\Models\Incident;
use App\Services\CommunityVerificationService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CommunityVerificationController extends Controller
{
    public function __construct(
        private readonly CommunityVerificationService $verificationService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $incidents = Incident::query()
            ->with(['category:id,name', 'ward:id,name', 'municipality:id,name', 'communityVerifications'])
            ->when(! $user->isSuperAdmin() && $user->municipality_id, fn ($q) => $q->where('municipality_id', $user->municipality_id))
            ->whereIn('status', [
                IncidentStatus::AWAITING_CITIZEN_VERIFICATION->value,
                IncidentStatus::RESOLVED->value,
                IncidentStatus::CLOSED->value,
            ])
            ->latest('updated_at')
            ->paginate(12)
            ->withQueryString();

        $summaries = [];
        foreach ($incidents as $incident) {
            $summaries[$incident->id] = $this->verificationService->summaryForIncident($incident);
        }

        return view('incidents.community.index', compact('incidents', 'summaries'));
    }

    public function store(Request $request, Incident $incident): RedirectResponse
    {
        $user = $request->user();
        if (! $user->isSuperAdmin() && $user->municipality_id && $incident->municipality_id !== $user->municipality_id) {
            abort(403, 'Cross-municipality verification denied.');
        }

        $validated = $request->validate([
            'verification_status' => ['required_without:status', 'in:repair_complete,issue_persists,poor_quality'],
            'status' => ['nullable', 'in:repair_complete,issue_persists,poor_quality'],
            'comments' => ['nullable', 'string', 'max:2000'],
        ]);

        $validated['verification_status'] = $validated['verification_status'] ?? $validated['status'];

        try {
            $this->verificationService->submit(
                citizen: $user,
                incident: $incident,
                data: $validated,
                ipAddress: $request->ip(),
            );
        } catch (DomainException $e) {
            return back()->withErrors(['verification' => $e->getMessage()]);
        }

        return back()->with('status', "Community verification recorded for {$incident->reference_code}.");
    }
}
