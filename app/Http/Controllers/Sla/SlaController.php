<?php

namespace App\Http\Controllers\Sla;

use App\Enums\PriorityLevel;
use App\Http\Controllers\Controller;
use App\Models\SlaEscalation;
use App\Models\SlaPolicy;
use App\Models\SlaTracking;
use App\Services\SlaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SlaController extends Controller
{
    public function __construct(
        private readonly SlaService $slaService,
    ) {}

    public function dashboard(Request $request): View
    {
        if (! $request->user()->isSuperAdmin() && ! $request->user()->hasPermission('sla.view')) {
            abort(403);
        }

        $user = $request->user();
        $baseQuery = SlaTracking::with(['incident:id,reference_code,title,priority_level,status', 'policy'])
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where('municipality_id', $user->municipality_id));

        $counts = [
            'on_track' => (clone $baseQuery)->where('status', 'on_track')->count(),
            'approaching' => (clone $baseQuery)->where('status', 'approaching')->count(),
            'breached' => (clone $baseQuery)->where('status', 'breached')->count(),
            'paused' => (clone $baseQuery)->where('status', 'paused')->count(),
        ];

        $trackings = (clone $baseQuery)->orderBy('resolution_due_at')->paginate(15);

        return view('sla.dashboard', compact('counts', 'trackings'));
    }

    public function policies(Request $request): View
    {
        if (! $request->user()->isSuperAdmin() && ! $request->user()->hasPermission('sla.view')) {
            abort(403);
        }

        $user = $request->user();
        $policies = SlaPolicy::when(! $user->isSuperAdmin(), function ($q) use ($user) {
            $q->where('municipality_id', $user->municipality_id)->orWhereNull('municipality_id');
        })->orderBy('priority_level')->get();

        return view('sla.policies', [
            'policies' => $policies,
            'priorities' => PriorityLevel::cases(),
        ]);
    }

    public function storePolicy(Request $request): RedirectResponse
    {
        if (! $request->user()->isSuperAdmin() && ! $request->user()->hasPermission('sla.configure')) {
            abort(403);
        }

        $validated = $request->validate([
            'priority_level' => ['required', Rule::enum(PriorityLevel::class)],
            'response_minutes' => ['required', 'integer', 'min:1', 'max:43200'],
            'resolution_minutes' => ['required', 'integer', 'min:1', 'max:259200'],
            'working_hours_only' => ['nullable', 'boolean'],
            'timezone' => ['required', 'timezone'],
        ]);

        SlaPolicy::create([
            'municipality_id' => $request->user()->isSuperAdmin() ? null : $request->user()->municipality_id,
            'priority_level' => $validated['priority_level'],
            'response_minutes' => $validated['response_minutes'],
            'resolution_minutes' => $validated['resolution_minutes'],
            'working_hours_only' => (bool) ($validated['working_hours_only'] ?? false),
            'timezone' => $validated['timezone'],
            'is_active' => true,
        ]);

        return back()->with('status', 'SLA policy saved.');
    }

    public function escalations(Request $request): View
    {
        if (! $request->user()->isSuperAdmin() && ! $request->user()->hasPermission('sla.view')) {
            abort(403);
        }

        $user = $request->user();
        $escalations = SlaEscalation::with(['incident:id,reference_code,title', 'notifiedUser:id,name,email'])
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where('municipality_id', $user->municipality_id))
            ->latest('escalated_at')
            ->paginate(20);

        return view('sla.escalations', compact('escalations'));
    }

    public function pauseTracking(Request $request, SlaTracking $tracking): RedirectResponse
    {
        if (! $request->user()->isSuperAdmin() && ! $request->user()->hasPermission('sla.exception')) {
            abort(403);
        }

        if (! $request->user()->isSuperAdmin() && (int) $tracking->municipality_id !== (int) $request->user()->municipality_id) {
            abort(403);
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $this->slaService->pauseWithException($request->user(), $tracking, $validated['reason']);

        return back()->with('status', 'SLA timer paused with audited exception.');
    }
}
