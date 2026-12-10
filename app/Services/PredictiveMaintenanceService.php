<?php

namespace App\Services;

use App\Enums\AssetCondition;
use App\Models\Asset;
use App\Models\AssetFailurePrediction;
use App\Models\AssetPredictionHistory;
use Illuminate\Support\Facades\DB;

class PredictiveMaintenanceService
{
    public function evaluateAsset(Asset $asset, int $periodDays = 365): AssetFailurePrediction
    {
        $cutoff = now()->subDays($periodDays);

        $incidentCount = $asset->incidents()->where('created_at', '>=', $cutoff)->count();
        $reopenedIncidents = $asset->incidents()->where('created_at', '>=', $cutoff)->where('status', 'reopened')->count();
        $maintenanceCount = $asset->maintenanceHistories()->where('created_at', '>=', $cutoff)->count();
        $inspectionCount = $asset->inspections()->where('created_at', '>=', $cutoff)->count();
        $poorInspections = $asset->inspections()
            ->where('created_at', '>=', $cutoff)
            ->whereIn('condition_rating', ['poor', 'critical'])
            ->count();

        $totalSignals = $incidentCount + $maintenanceCount + $inspectionCount;

        $conditionValue = $asset->condition instanceof AssetCondition
            ? $asset->condition->value
            : (string) $asset->condition;

        $conditionScore = match ($conditionValue) {
            'critical' => 90,
            'poor' => 70,
            'fair' => 40,
            'good' => 15,
            default => 5,
        };

        $ageYears = $asset->installed_at ? max(0, $asset->installed_at->diffInYears(now())) : null;
        $ageScore = $ageYears !== null ? min(100, $ageYears * 5) : 0;

        $recurrenceScore = min(100, round(
            (min(100, $incidentCount * 18 + $reopenedIncidents * 20) * 0.35) +
            ($conditionScore * 0.30) +
            (min(100, $poorInspections * 25 + $maintenanceCount * 12) * 0.25) +
            ($ageScore * 0.10),
            2
        ));

        if ($totalSignals < 2) {
            $confidence = 'insufficient_data';
            $trend = 'insufficient_data';
            $note = 'Insufficient historical data for reliable prediction.';
        } else {
            $confidence = $totalSignals >= 5 ? 'high' : 'moderate';
            $trend = ($reopenedIncidents > 0 || $poorInspections >= 2 || in_array($conditionValue, ['poor', 'critical'], true))
                ? 'worsening'
                : ($incidentCount === 0 ? 'improving' : 'stable');
            $note = "Evaluated {$totalSignals} historical records over {$periodDays} days.";
        }

        $priority = match (true) {
            $recurrenceScore >= 75 => 'critical',
            $recurrenceScore >= 50 => 'high',
            $recurrenceScore >= 25 => 'moderate',
            default => 'low',
        };

        $factors = [
            'incident_count' => $incidentCount,
            'reopened_incidents' => $reopenedIncidents,
            'maintenance_records' => $maintenanceCount,
            'inspection_count' => $inspectionCount,
            'poor_or_critical_inspections' => $poorInspections,
            'current_condition' => $conditionValue,
            'asset_age_years' => $ageYears,
        ];

        return DB::transaction(function () use ($asset, $recurrenceScore, $priority, $trend, $confidence, $note, $factors, $periodDays) {
            $prediction = AssetFailurePrediction::updateOrCreate(
                ['asset_id' => $asset->id],
                [
                    'municipality_id' => $asset->municipality_id,
                    'failure_recurrence_score' => $recurrenceScore,
                    'maintenance_priority' => $priority,
                    'risk_trend' => $trend,
                    'confidence_level' => $confidence,
                    'data_sufficiency_note' => $note,
                    'contributing_factors' => $factors,
                    'data_period_days' => $periodDays,
                    'calculated_at' => now(),
                ]
            );

            AssetPredictionHistory::create([
                'asset_id' => $asset->id,
                'failure_recurrence_score' => $recurrenceScore,
                'maintenance_priority' => $priority,
                'confidence_level' => $confidence,
                'contributing_factors' => $factors,
                'recorded_at' => now(),
            ]);

            return $prediction;
        });
    }

    public function evaluateMunicipality(int $municipalityId): int
    {
        $count = 0;
        Asset::where('municipality_id', $municipalityId)
            ->whereNull('archived_at')
            ->chunkById(100, function ($assets) use (&$count) {
                foreach ($assets as $asset) {
                    $this->evaluateAsset($asset);
                    $count++;
                }
            });

        return $count;
    }
}
