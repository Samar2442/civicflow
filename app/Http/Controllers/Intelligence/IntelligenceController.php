<?php

namespace App\Http\Controllers\Intelligence;

use App\Http\Controllers\Controller;
use App\Models\AnomalyFlag;
use App\Models\AssetFailurePrediction;
use App\Models\Department;
use App\Models\Municipality;
use App\Models\ResourceAllocationRecommendation;
use App\Models\Ward;
use App\Services\AnalyticsExportService;
use App\Services\AnomalyDetectionService;
use App\Services\PredictiveMaintenanceService;
use App\Services\ResourceAllocationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class IntelligenceController extends Controller
{
    public function __construct(
        private readonly PredictiveMaintenanceService $predictiveService,
        private readonly ResourceAllocationService $allocationService,
        private readonly AnomalyDetectionService $anomalyService,
        private readonly AnalyticsExportService $analyticsService,
    ) {}

    private function resolveMunicipalityId(Request $request): ?int
    {
        $user = $request->user();
        if ($user->isSuperAdmin()) {
            return $request->integer('municipality_id') ?: ($user->municipality_id ?? Municipality::value('id'));
        }

        return $user->municipality_id;
    }

    public function predictive(Request $request): View
    {
        $municipalityId = $this->resolveMunicipalityId($request);

        $predictions = AssetFailurePrediction::query()
            ->with(['asset:id,asset_code,name,condition,ward_id', 'asset.ward:id,name'])
            ->when($municipalityId, fn ($q) => $q->where('municipality_id', $municipalityId))
            ->orderByDesc('failure_recurrence_score')
            ->paginate(15)
            ->withQueryString();

        return view('intelligence.predictive', compact('predictions'));
    }

    public function runPredictive(Request $request): RedirectResponse
    {
        $municipalityId = $this->resolveMunicipalityId($request);
        $count = $municipalityId ? $this->predictiveService->evaluateMunicipality($municipalityId) : 0;

        return back()->with('status', "Evaluated predictive failure indicators for {$count} infrastructure assets.");
    }

    public function allocations(Request $request): View
    {
        $municipalityId = $this->resolveMunicipalityId($request);

        $recommendations = ResourceAllocationRecommendation::query()
            ->with([
                'incident:id,reference_code,title,priority_level,risk_score,status',
                'originalDepartment:id,name',
                'recommendedDepartment:id,name',
                'recommendedOfficer:id,name',
                'approver:id,name',
            ])
            ->when($municipalityId, fn ($q) => $q->where('municipality_id', $municipalityId))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('intelligence.allocations', compact('recommendations'));
    }

    public function generateAllocations(Request $request): RedirectResponse
    {
        $municipalityId = $this->resolveMunicipalityId($request);
        $created = $municipalityId ? $this->allocationService->generateRecommendations($municipalityId) : collect();

        return back()->with('status', "Generated {$created->count()} explainable resource allocation recommendations.");
    }

    public function decideAllocation(Request $request, ResourceAllocationRecommendation $recommendation): RedirectResponse
    {
        $user = $request->user();
        if (! $user->hasPermission('allocation.approve')) {
            abort(403, 'Allocation approval permission required.');
        }
        if (! $user->isSuperAdmin() && $recommendation->municipality_id !== $user->municipality_id) {
            abort(403, 'Cross-municipality access denied.');
        }

        $validated = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'decision_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->allocationService->decide($user, $recommendation, $validated['decision'], $validated['decision_reason'] ?? null);

        return back()->with('status', "Allocation recommendation #{$recommendation->id} marked {$validated['decision']}.");
    }

    public function anomalies(Request $request): View
    {
        $municipalityId = $this->resolveMunicipalityId($request);

        $flags = AnomalyFlag::query()
            ->with(['assignedAuditor:id,name'])
            ->when($municipalityId, fn ($q) => $q->where('municipality_id', $municipalityId))
            ->when($request->filled('review_status'), fn ($q) => $q->where('review_status', $request->string('review_status')->toString()))
            ->latest('detected_at')
            ->paginate(15)
            ->withQueryString();

        return view('intelligence.anomalies', compact('flags'));
    }

    public function scanAnomalies(Request $request): RedirectResponse
    {
        $municipalityId = $this->resolveMunicipalityId($request);
        $flags = $municipalityId ? $this->anomalyService->scanMunicipality($municipalityId) : collect();

        return back()->with('status', "Anomaly scan completed. {$flags->count()} new risk indicators flagged for review.");
    }

    public function reviewAnomaly(Request $request, AnomalyFlag $flag): RedirectResponse
    {
        $user = $request->user();
        if (! $user->hasPermission('anomaly.review')) {
            abort(403, 'Anomaly review permission required.');
        }
        if (! $user->isSuperAdmin() && $flag->municipality_id !== $user->municipality_id) {
            abort(403, 'Cross-municipality access denied.');
        }

        $validated = $request->validate([
            'review_status' => ['required', 'in:under_review,confirmed_risk,dismissed,resolved'],
            'resolution_notes' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        $this->anomalyService->reviewFlag($user, $flag, $validated['review_status'], $validated['resolution_notes']);

        return back()->with('status', "Anomaly flag {$flag->reference_code} updated.");
    }

    public function analytics(Request $request): View
    {
        $municipalityId = $this->resolveMunicipalityId($request);
        $kpis = $this->analyticsService->getMunicipalKpis($municipalityId);

        $wardStats = Ward::query()
            ->when($municipalityId, fn ($q) => $q->where('municipality_id', $municipalityId))
            ->withCount(['incidents', 'assets'])
            ->orderByDesc('incidents_count')
            ->limit(10)
            ->get();

        $departmentStats = Department::query()
            ->when($municipalityId, fn ($q) => $q->where('municipality_id', $municipalityId))
            ->withCount(['incidents', 'workOrders'])
            ->orderByDesc('incidents_count')
            ->limit(10)
            ->get();

        return view('intelligence.analytics', compact('kpis', 'wardStats', 'departmentStats'));
    }

    public function exportCsv(Request $request): Response
    {
        $user = $request->user();
        if (! $user->hasPermission('analytics.export')) {
            abort(403, 'Analytics export permission required.');
        }

        $municipalityId = $this->resolveMunicipalityId($request);
        $csv = $this->analyticsService->exportSanitizedIncidentsCsv($user, $municipalityId);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="civicflow-incidents-report-' . now()->format('Y-m-d') . '.csv"',
        ]);
    }

    public function exportPrintReport(Request $request): View
    {
        $user = $request->user();
        if (! $user->hasPermission('analytics.export')) {
            abort(403, 'Analytics export permission required.');
        }

        $municipalityId = $this->resolveMunicipalityId($request);
        $kpis = $this->analyticsService->getMunicipalKpis($municipalityId);
        $municipality = $municipalityId ? Municipality::find($municipalityId) : null;

        return view('intelligence.report_print', compact('kpis', 'municipality'));
    }
}
