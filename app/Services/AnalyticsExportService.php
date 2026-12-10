<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\Budget;
use App\Models\CitizenFeedback;
use App\Models\Contractor;
use App\Models\Expenditure;
use App\Models\Incident;
use App\Models\Inspection;
use App\Models\SlaTracking;
use App\Models\User;
use App\Models\WorkOrder;

class AnalyticsExportService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function getMunicipalKpis(?int $municipalityId): array
    {
        $assetQuery = Asset::query()->when($municipalityId, fn ($q) => $q->where('municipality_id', $municipalityId))->whereNull('archived_at');
        $incidentQuery = Incident::query()->when($municipalityId, fn ($q) => $q->where('municipality_id', $municipalityId));
        $inspectionQuery = Inspection::query()->when($municipalityId, fn ($q) => $q->where('municipality_id', $municipalityId));
        $workOrderQuery = WorkOrder::query()->when($municipalityId, fn ($q) => $q->where('municipality_id', $municipalityId));
        $slaQuery = SlaTracking::query()->when($municipalityId, fn ($q) => $q->where('municipality_id', $municipalityId));
        $budgetQuery = Budget::query()->when($municipalityId, fn ($q) => $q->where('municipality_id', $municipalityId));
        $expenditureQuery = Expenditure::query()->when($municipalityId, fn ($q) => $q->where('municipality_id', $municipalityId));

        $totalAssets = (clone $assetQuery)->count();
        $healthyAssets = (clone $assetQuery)->whereIn('condition', ['excellent', 'good'])->count();
        $totalIncidents = (clone $incidentQuery)->count();
        $resolvedIncidents = (clone $incidentQuery)->whereIn('status', ['resolved', 'closed', 'awaiting_citizen_verification'])->count();
        $criticalBacklog = (clone $incidentQuery)->where('priority_level', 'critical')->whereNotIn('status', ['resolved', 'closed', 'rejected'])->count();
        $totalInspections = (clone $inspectionQuery)->count();
        $completedInspections = (clone $inspectionQuery)->whereIn('status', ['completed', 'approved'])->count();
        $totalSla = (clone $slaQuery)->count();
        $breachedSla = (clone $slaQuery)->where('status', 'breached')->count();
        $totalWorkOrders = (clone $workOrderQuery)->count();
        $reworkOrders = (clone $workOrderQuery)->where('rework_count', '>', 0)->count();

        $approvedBudgetMinor = (int) (clone $budgetQuery)->where('status', 'approved')->sum('approved_amount_minor');
        $actualExpenditureMinor = (int) (clone $expenditureQuery)->whereIn('payment_status', ['approved', 'scheduled', 'paid'])->sum('amount_minor');

        $avgSatisfaction = CitizenFeedback::query()
            ->when($municipalityId, fn ($q) => $q->whereHas('incident', fn ($iq) => $iq->where('municipality_id', $municipalityId)))
            ->avg('rating');

        $avgContractorScore = Contractor::query()
            ->whereHas('municipalities', fn ($q) => $municipalityId ? $q->where('municipalities.id', $municipalityId) : $q)
            ->with('latestPerformance')
            ->get()
            ->map(fn ($c) => $c->latestPerformance?->overall_score)
            ->filter()
            ->avg();

        return [
            'infrastructure_health_index' => $totalAssets > 0 ? round(($healthyAssets / $totalAssets) * 100, 1) : 0.0,
            'total_assets' => $totalAssets,
            'total_incidents' => $totalIncidents,
            'incident_resolution_rate' => $totalIncidents > 0 ? round(($resolvedIncidents / $totalIncidents) * 100, 1) : 0.0,
            'critical_backlog' => $criticalBacklog,
            'sla_compliance_rate' => $totalSla > 0 ? round((($totalSla - $breachedSla) / $totalSla) * 100, 1) : 100.0,
            'inspection_completion_rate' => $totalInspections > 0 ? round(($completedInspections / $totalInspections) * 100, 1) : 0.0,
            'repair_recurrence_rate' => $totalWorkOrders > 0 ? round(($reworkOrders / $totalWorkOrders) * 100, 1) : 0.0,
            'budget_utilization_rate' => $approvedBudgetMinor > 0 ? round(($actualExpenditureMinor / $approvedBudgetMinor) * 100, 1) : 0.0,
            'approved_budget_minor' => $approvedBudgetMinor,
            'actual_expenditure_minor' => $actualExpenditureMinor,
            'avg_contractor_score' => $avgContractorScore ? round((float) $avgContractorScore, 1) : null,
            'citizen_satisfaction' => $avgSatisfaction ? round((float) $avgSatisfaction, 2) : null,
        ];
    }

    public function exportSanitizedIncidentsCsv(User $actor, ?int $municipalityId): string
    {
        $rows = Incident::query()
            ->with(['category:id,name', 'ward:id,name', 'department:id,name'])
            ->when($municipalityId, fn ($q) => $q->where('municipality_id', $municipalityId))
            ->latest('created_at')
            ->limit(2000)
            ->get();

        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, ['Reference', 'Title', 'Category', 'Ward', 'Department', 'Status', 'Priority', 'Risk Score', 'Reported At']);

        foreach ($rows as $incident) {
            fputcsv($handle, [
                $incident->reference_code,
                $incident->title,
                $incident->category?->name ?? 'N/A',
                $incident->ward?->name ?? 'N/A',
                $incident->department?->name ?? 'Unassigned',
                $incident->status->value ?? (string) $incident->status,
                $incident->priority_level?->value ?? ($incident->priority_level ?? 'N/A'),
                $incident->risk_score ?? '0.00',
                $incident->created_at?->toIso8601String() ?? '',
            ]);
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        $this->auditLogger->log(
            action: 'analytics.exported_csv',
            actor: $actor,
            newValues: ['rows_exported' => $rows->count()],
            municipalityId: $municipalityId,
        );

        return $csv ?: '';
    }
}
