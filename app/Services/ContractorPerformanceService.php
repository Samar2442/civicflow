<?php

namespace App\Services;

use App\Enums\WorkOrderStatus;
use App\Models\Contractor;
use App\Models\ContractorPerformance;
use App\Models\ContractorPerformanceHistory;
use App\Models\WorkOrder;

class ContractorPerformanceService
{
    public function recalculate(Contractor $contractor, ?WorkOrder $triggerWorkOrder = null): ContractorPerformance
    {
        $completed = WorkOrder::with('evidence')
            ->where('contractor_id', $contractor->id)
            ->where('status', WorkOrderStatus::COMPLETED->value)
            ->get();

        $count = $completed->count();
        if ($count === 0) {
            return ContractorPerformance::updateOrCreate(
                ['contractor_id' => $contractor->id],
                [
                    'municipality_id' => $contractor->municipality_id,
                    'completed_work_orders_count' => 0,
                    'on_time_score' => 100.00,
                    'quality_score' => 100.00,
                    'rework_score' => 100.00,
                    'evidence_score' => 100.00,
                    'recurrence_score' => 100.00,
                    'inspection_score' => 100.00,
                    'overall_score' => 100.00,
                    'calculated_at' => now(),
                ]
            );
        }

        // 1. On-time completion (25%)
        $onTimeCount = $completed->filter(function (WorkOrder $wo) {
            if (! $wo->expected_completion_date || ! $wo->actual_completed_at) {
                return true;
            }

            return $wo->actual_completed_at->startOfDay()->lte($wo->expected_completion_date);
        })->count();
        $onTimeScore = round(($onTimeCount / $count) * 100, 2);

        // 2. Work quality & 3. Rework frequency (30% & 15%)
        $totalReworks = $completed->sum('rework_count');
        $qualityScore = round(max(0, 100 - (($totalReworks / $count) * 25)), 2);
        $reworkScore = round(max(0, 100 - (($totalReworks / $count) * 35)), 2);

        // 4. Evidence compliance (10%): before + after evidence present
        $compliantCount = $completed->filter(function (WorkOrder $wo) {
            $stages = $wo->evidence->pluck('stage')->unique();

            return $stages->contains('before') && $stages->contains('after');
        })->count();
        $evidenceScore = round(($compliantCount / $count) * 100, 2);

        // 5. Complaint recurrence (10%)
        $reopenedCount = $completed->filter(fn (WorkOrder $wo) => $wo->incident && $wo->incident->status->value === 'reopened')->count();
        $recurrenceScore = round(max(0, 100 - (($reopenedCount / $count) * 50)), 2);

        // 6. Inspection outcome (10%)
        $inspectionScore = $qualityScore;

        $overall = round(
            ($onTimeScore * 0.25)
            + ($qualityScore * 0.30)
            + ($reworkScore * 0.15)
            + ($evidenceScore * 0.10)
            + ($recurrenceScore * 0.10)
            + ($inspectionScore * 0.10),
            2
        );

        $perf = ContractorPerformance::updateOrCreate(
            ['contractor_id' => $contractor->id],
            [
                'municipality_id' => $contractor->municipality_id,
                'completed_work_orders_count' => $count,
                'on_time_score' => $onTimeScore,
                'quality_score' => $qualityScore,
                'rework_score' => $reworkScore,
                'evidence_score' => $evidenceScore,
                'recurrence_score' => $recurrenceScore,
                'inspection_score' => $inspectionScore,
                'overall_score' => $overall,
                'calculated_at' => now(),
            ]
        );

        ContractorPerformanceHistory::create([
            'contractor_id' => $contractor->id,
            'work_order_id' => $triggerWorkOrder?->id,
            'overall_score' => $overall,
            'factor_breakdown' => [
                'on_time' => $onTimeScore,
                'quality' => $qualityScore,
                'rework' => $reworkScore,
                'evidence' => $evidenceScore,
                'recurrence' => $recurrenceScore,
                'inspection' => $inspectionScore,
            ],
            'notes' => $triggerWorkOrder ? "Recalculated after {$triggerWorkOrder->reference_code}" : 'Manual recalculation',
            'recorded_at' => now(),
        ]);

        return $perf;
    }
}
