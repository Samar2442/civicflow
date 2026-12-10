<?php

namespace App\Services;

use App\Models\AnomalyFlag;
use App\Models\Contractor;
use App\Models\Expenditure;
use App\Models\Incident;
use App\Models\SlaTracking;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class AnomalyDetectionService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function scanMunicipality(int $municipalityId): Collection
    {
        $flags = collect();

        // 1. Unusual expenditure variance (> 35% above estimated work order cost)
        $workOrders = WorkOrder::query()
            ->where('municipality_id', $municipalityId)
            ->where('estimated_cost_cents', '>', 0)
            ->where('actual_cost_cents', '>', 0)
            ->get();

        foreach ($workOrders as $wo) {
            if ($wo->actual_cost_cents > (int) round($wo->estimated_cost_cents * 1.35)) {
                $variancePct = round((($wo->actual_cost_cents - $wo->estimated_cost_cents) / $wo->estimated_cost_cents) * 100, 1);
                $flags->push($this->recordFlagIfNew(
                    municipalityId: $municipalityId,
                    type: 'unusual_expenditure_pattern',
                    severity: $variancePct >= 75 ? 'high' : 'medium',
                    subjectType: WorkOrder::class,
                    subjectId: $wo->id,
                    riskScore: min(95, 50 + ($variancePct / 2)),
                    description: "Work order {$wo->reference_code} actual cost exceeded estimate by {$variancePct}%.",
                    evidence: ['work_order_id' => $wo->id, 'estimated_cents' => $wo->estimated_cost_cents, 'actual_cents' => $wo->actual_cost_cents],
                ));
            }
        }

        // 2. Repeated repair failures (rework count >= 2)
        $reworkOrders = WorkOrder::query()
            ->where('municipality_id', $municipalityId)
            ->where('rework_count', '>=', 2)
            ->get();

        foreach ($reworkOrders as $wo) {
            $flags->push($this->recordFlagIfNew(
                municipalityId: $municipalityId,
                type: 'repeated_repair_failure',
                severity: $wo->rework_count >= 3 ? 'high' : 'medium',
                subjectType: WorkOrder::class,
                subjectId: $wo->id,
                riskScore: min(95, 45 + ($wo->rework_count * 15)),
                description: "Work order {$wo->reference_code} required {$wo->rework_count} rework cycles.",
                evidence: ['work_order_id' => $wo->id, 'rework_count' => $wo->rework_count],
            ));
        }

        // 3. Repeated contractor claims (>= 3 expenditures in 30 days)
        $contractorCounts = Expenditure::query()
            ->where('municipality_id', $municipalityId)
            ->whereNotNull('contractor_id')
            ->where('created_at', '>=', now()->subDays(30))
            ->select('contractor_id', DB::raw('COUNT(*) as claim_count'))
            ->groupBy('contractor_id')
            ->having('claim_count', '>=', 3)
            ->get();

        foreach ($contractorCounts as $row) {
            $flags->push($this->recordFlagIfNew(
                municipalityId: $municipalityId,
                type: 'repeated_contractor_claims',
                severity: $row->claim_count >= 6 ? 'high' : 'medium',
                subjectType: Contractor::class,
                subjectId: (int) $row->contractor_id,
                riskScore: min(90, 40 + ($row->claim_count * 8)),
                description: "Contractor #{$row->contractor_id} submitted {$row->claim_count} expenditure claims within 30 days.",
                evidence: ['contractor_id' => $row->contractor_id, 'claim_count_30d' => $row->claim_count],
            ));
        }

        // 4. Repeated SLA overrides / pauses (>= 2 escalations)
        $slaEscalations = SlaTracking::query()
            ->where('municipality_id', $municipalityId)
            ->where('current_escalation_level', '>=', 2)
            ->get();

        foreach ($slaEscalations as $tracking) {
            $flags->push($this->recordFlagIfNew(
                municipalityId: $municipalityId,
                type: 'repeated_sla_escalations',
                severity: $tracking->current_escalation_level >= 3 ? 'high' : 'medium',
                subjectType: Incident::class,
                subjectId: $tracking->incident_id,
                riskScore: min(90, 45 + ($tracking->current_escalation_level * 12)),
                description: "Incident #{$tracking->incident_id} reached SLA escalation level {$tracking->current_escalation_level}.",
                evidence: ['sla_tracking_id' => $tracking->id, 'escalation_level' => $tracking->current_escalation_level],
            ));
        }

        return $flags->filter()->values();
    }

    private function recordFlagIfNew(
        int $municipalityId,
        string $type,
        string $severity,
        string $subjectType,
        int $subjectId,
        float $riskScore,
        string $description,
        array $evidence,
    ): ?AnomalyFlag {
        $existing = AnomalyFlag::where('municipality_id', $municipalityId)
            ->where('anomaly_type', $type)
            ->where('subject_type', $subjectType)
            ->where('subject_id', $subjectId)
            ->whereIn('review_status', ['open', 'under_review'])
            ->first();

        if ($existing) {
            return null;
        }

        return AnomalyFlag::create([
            'reference_code' => 'ANM-' . now()->format('Y') . '-' . strtoupper(Str::random(6)),
            'municipality_id' => $municipalityId,
            'anomaly_type' => $type,
            'severity' => $severity,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'risk_score' => round($riskScore, 2),
            'description' => $description,
            'evidence_references' => $evidence,
            'review_status' => 'open',
            'detected_at' => now(),
        ]);
    }

    public function reviewFlag(User $auditor, AnomalyFlag $flag, string $status, string $notes): AnomalyFlag
    {
        if (! in_array($status, ['under_review', 'confirmed_risk', 'dismissed', 'resolved'], true)) {
            throw new InvalidArgumentException('Invalid anomaly review status.');
        }

        return DB::transaction(function () use ($auditor, $flag, $status, $notes) {
            $oldStatus = $flag->review_status;

            $flag->update([
                'review_status' => $status,
                'assigned_auditor_id' => $auditor->id,
                'resolution_notes' => $notes,
                'reviewed_at' => now(),
            ]);

            $this->auditLogger->log(
                action: 'anomaly.reviewed',
                actor: $auditor,
                auditable: $flag,
                oldValues: ['review_status' => $oldStatus],
                newValues: ['review_status' => $status, 'resolution_notes' => $notes],
                municipalityId: $flag->municipality_id,
            );

            return $flag->fresh();
        });
    }
}
