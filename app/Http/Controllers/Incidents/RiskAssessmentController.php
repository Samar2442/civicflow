<?php

namespace App\Http\Controllers\Incidents;

use App\Http\Controllers\Controller;
use App\Models\Incident;
use App\Models\RiskFactorConfiguration;
use App\Services\AuditLogger;
use App\Services\IncidentService;
use App\Services\RiskScoringService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RiskAssessmentController extends Controller
{
    public function __construct(
        private readonly RiskScoringService $riskService,
        private readonly IncidentService $incidentService,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function queue(Request $request): View
    {
        if (! $request->user()->isSuperAdmin() && ! $request->user()->hasPermission('risk.view')) {
            abort(403);
        }

        $query = Incident::query()
            ->with(['category:id,name', 'ward:id,name', 'department:id,name'])
            ->orderByDesc('risk_score');

        $this->incidentService->scopeForUser($query, $request->user());

        $incidents = $query->paginate(15)->withQueryString();
        $config = RiskFactorConfiguration::forMunicipality($request->user()->municipality_id);

        return view('incidents.risk.queue', compact('incidents', 'config'));
    }

    public function show(Request $request, Incident $incident): View
    {
        $this->authorize('view', $incident);

        if (! $request->user()->isSuperAdmin() && ! $request->user()->hasPermission('risk.view')) {
            abort(403);
        }

        $incident->load([
            'category',
            'ward',
            'asset',
            'latestRiskAssessment.factors',
            'riskScoreHistory',
        ]);

        return view('incidents.risk.show', compact('incident'));
    }

    public function reassess(Request $request, Incident $incident): RedirectResponse
    {
        $this->authorize('validate', $incident);

        $this->riskService->evaluate($incident, 'manual_reassessment', $request->user());

        return back()->with('status', 'Infrastructure risk score recalculated.');
    }

    public function updateConfiguration(Request $request): RedirectResponse
    {
        if (! $request->user()->isSuperAdmin() && ! $request->user()->hasPermission('risk.configure')) {
            abort(403);
        }

        $validated = $request->validate([
            'safety' => ['required', 'numeric', 'min:0', 'max:1'],
            'public_impact' => ['required', 'numeric', 'min:0', 'max:1'],
            'location_importance' => ['required', 'numeric', 'min:0', 'max:1'],
            'issue_duration' => ['required', 'numeric', 'min:0', 'max:1'],
            'emergency_potential' => ['required', 'numeric', 'min:0', 'max:1'],
            'infrastructure_vulnerability' => ['required', 'numeric', 'min:0', 'max:1'],
        ]);

        $sum = array_sum(array_map('floatval', $validated));
        if (abs($sum - 1.0) > 0.001) {
            return back()->withErrors(['weights' => "Risk factor weights must sum to 1.00 (currently {$sum})."]);
        }

        $municipalityId = $request->user()->isSuperAdmin() ? null : $request->user()->municipality_id;
        $config = RiskFactorConfiguration::updateOrCreate(
            ['municipality_id' => $municipalityId],
            [
                'weights' => array_map('floatval', $validated),
                'bands' => RiskFactorConfiguration::DEFAULT_BANDS,
                'duplicate_weights' => RiskFactorConfiguration::DEFAULT_DUPLICATE_WEIGHTS,
                'version' => 'v1.' . now()->format('YmdHis'),
                'updated_by' => $request->user()->id,
            ]
        );

        $this->auditLogger->log(
            action: 'risk.configuration_updated',
            actor: $request->user(),
            auditable: $config,
            newValues: ['weights' => $validated],
            municipalityId: $municipalityId,
        );

        return back()->with('status', 'Risk scoring policy weights updated.');
    }
}
