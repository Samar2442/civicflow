<?php

namespace App\Http\Controllers\Alerts;

use App\Http\Controllers\Controller;
use App\Models\EmergencyAlert;
use App\Models\Municipality;
use App\Models\Ward;
use App\Services\EmergencyAlertService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmergencyAlertController extends Controller
{
    public function __construct(
        private readonly EmergencyAlertService $alertService,
    ) {}

    public function publicIndex(Request $request): View
    {
        $user = $request->user();

        $alerts = EmergencyAlert::query()
            ->with(['municipality:id,name', 'ward:id,name'])
            ->when($user && ! $user->isSuperAdmin() && $user->municipality_id, fn ($q) => $q->where('municipality_id', $user->municipality_id))
            ->when($request->filled('severity'), fn ($q) => $q->where('severity', $request->string('severity')->toString()))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()), fn ($q) => $q->whereIn('status', ['active', 'acknowledged']))
            ->latest('published_at')
            ->paginate(15)
            ->withQueryString();

        return view('alerts.index', compact('alerts'));
    }

    public function manage(Request $request): View
    {
        $user = $request->user();

        $alerts = EmergencyAlert::query()
            ->with(['municipality:id,name', 'ward:id,name', 'publisher:id,name', 'acknowledger:id,name'])
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where('municipality_id', $user->municipality_id))
            ->latest('published_at')
            ->paginate(20)
            ->withQueryString();

        $municipalities = $user->isSuperAdmin()
            ? Municipality::where('is_active', true)->orderBy('name')->get(['id', 'name'])
            : Municipality::where('id', $user->municipality_id)->get(['id', 'name']);

        $municipalityId = $user->municipality_id ?? $municipalities->first()?->id;
        $wards = Ward::when($municipalityId, fn ($q) => $q->where('municipality_id', $municipalityId))
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('alerts.manage', compact('alerts', 'municipalities', 'wards'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'municipality_id' => ['nullable', 'integer', 'exists:municipalities,id'],
            'ward_id' => ['nullable', 'integer', 'exists:wards,id'],
            'category' => ['required', 'in:road_collapse,flooding,water_contamination,electrical_hazard,infrastructure_failure,public_safety,utility_disruption'],
            'severity' => ['required', 'in:advisory,warning,critical,emergency'],
            'title' => ['required', 'string', 'max:200'],
            'instructions' => ['required', 'string', 'max:4000'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'expires_at' => ['nullable', 'date', 'after:now'],
        ]);

        if (! $user->isSuperAdmin()) {
            $validated['municipality_id'] = $user->municipality_id;
        } else {
            $validated['municipality_id'] = $validated['municipality_id'] ?? $user->municipality_id ?? Municipality::value('id');
        }

        $alert = $this->alertService->publish($user, $validated);

        return redirect()
            ->route('alerts.manage')
            ->with('status', "Emergency alert {$alert->reference_code} published.");
    }

    public function acknowledge(Request $request, EmergencyAlert $alert): RedirectResponse
    {
        $user = $request->user();
        if (! $user->isSuperAdmin() && $alert->municipality_id !== $user->municipality_id) {
            abort(403, 'Cross-municipality access denied.');
        }

        $this->alertService->acknowledge($user, $alert);

        return back()->with('status', "Alert {$alert->reference_code} acknowledged.");
    }

    public function withdraw(Request $request, EmergencyAlert $alert): RedirectResponse
    {
        $user = $request->user();
        if (! $user->isSuperAdmin() && $alert->municipality_id !== $user->municipality_id) {
            abort(403, 'Cross-municipality access denied.');
        }

        $validated = $request->validate([
            'withdrawal_reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $this->alertService->withdraw($user, $alert, $validated['withdrawal_reason']);

        return back()->with('status', "Alert {$alert->reference_code} withdrawn.");
    }
}
