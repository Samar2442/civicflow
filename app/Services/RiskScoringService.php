<?php

namespace App\Services;

use App\Enums\AssetCondition;
use App\Enums\PriorityLevel;
use App\Models\Incident;
use App\Models\RiskAssessment;
use App\Models\RiskAssessmentFactor;
use App\Models\RiskFactorConfiguration;
use App\Models\RiskScoreHistory;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RiskScoringService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function evaluate(
        Incident $incident,
        string $triggerEvent = 'incident_submitted',
        ?User $actor = null,
    ): RiskAssessment {
        return DB::transaction(function () use ($incident, $triggerEvent, $actor): RiskAssessment {
            $locked = Incident::with(['category', 'asset', 'reports', 'linkedDuplicates'])
                ->lockForUpdate()
                ->findOrFail($incident->id);

            $config = RiskFactorConfiguration::forMunicipality($locked->municipality_id);
            $weights = $config->weights ?? RiskFactorConfiguration::DEFAULT_WEIGHTS;
            $bands = $config->bands ?? RiskFactorConfiguration::DEFAULT_BANDS;

            $previousScore = $locked->risk_score;
            $previousClass = $locked->priority_level?->value;
            $missingWarnings = [];

            // 1. Safety Impact (0-100)
            $safety = $this->scoreSafety($locked);

            // 2. Public Impact (0-100)
            $publicImpact = $this->scorePublicImpact($locked);

            // 3. Location Importance (0-100)
            [$locationScore, $locMissing] = $this->scoreLocationImportance($locked);
            if ($locMissing) {
                $missingWarnings[] = 'Location sensitivity metadata absent; applied conservative baseline (40/100).';
            }

            // 4. Issue Duration (0-100)
            [$durationScore, $durMissing] = $this->scoreIssueDuration($locked);
            if ($durMissing) {
                $missingWarnings[] = 'Observed timestamp absent; applied baseline duration score (25/100).';
            }

            // 5. Emergency Potential (0-100)
            $emergency = $this->scoreEmergencyPotential($locked);

            // 6. Infrastructure Vulnerability (0-100)
            [$vulnScore, $vulnMissing] = $this->scoreVulnerability($locked);
            if ($vulnMissing) {
                $missingWarnings[] = 'No linked infrastructure asset record; applied baseline vulnerability score (35/100).';
            }

            $factors = [
                ['key' => 'safety', 'label' => 'Safety Impact', 'weight' => (float) ($weights['safety'] ?? 0.30), 'raw' => $safety['score'], 'missing' => false, 'explanation' => $safety['explanation']],
                ['key' => 'public_impact', 'label' => 'Public Impact', 'weight' => (float) ($weights['public_impact'] ?? 0.20), 'raw' => $publicImpact['score'], 'missing' => false, 'explanation' => $publicImpact['explanation']],
                ['key' => 'location_importance', 'label' => 'Location Importance', 'weight' => (float) ($weights['location_importance'] ?? 0.15), 'raw' => $locationScore, 'missing' => $locMissing, 'explanation' => $locMissing ? 'Baseline 40/100 due to missing facility proximity data.' : 'Elevated due to sensitive/high-traffic corridor keywords or address.'],
                ['key' => 'issue_duration', 'label' => 'Issue Duration', 'weight' => (float) ($weights['issue_duration'] ?? 0.10), 'raw' => $durationScore, 'missing' => $durMissing, 'explanation' => $durMissing ? 'Baseline 25/100 due to missing observation timestamp.' : 'Computed from unresolved hours elapsed since observation/submission.'],
                ['key' => 'emergency_potential', 'label' => 'Emergency Potential', 'weight' => (float) ($weights['emergency_potential'] ?? 0.15), 'raw' => $emergency['score'], 'missing' => false, 'explanation' => $emergency['explanation']],
                ['key' => 'infrastructure_vulnerability', 'label' => 'Infrastructure Vulnerability', 'weight' => (float) ($weights['infrastructure_vulnerability'] ?? 0.10), 'raw' => $vulnScore, 'missing' => $vulnMissing, 'explanation' => $vulnMissing ? 'Baseline 35/100 (unlinked asset).' : 'Derived from linked asset condition & age.'],
            ];

            $finalScore = 0.0;
            foreach ($factors as &$f) {
                $f['weighted'] = round($f['raw'] * $f['weight'], 2);
                $finalScore += $f['weighted'];
            }
            unset($f);

            $finalScore = round(min(100.0, max(0.0, $finalScore)), 2);
            $classification = $this->classifyScore($finalScore, $bands);

            $assessment = RiskAssessment::create([
                'incident_id' => $locked->id,
                'municipality_id' => $locked->municipality_id,
                'configuration_id' => $config->id,
                'final_score' => $finalScore,
                'classification' => $classification->value,
                'calculation_version' => $config->version,
                'trigger_event' => $triggerEvent,
                'missing_data_warnings' => $missingWarnings,
                'assessed_by' => $actor?->id,
                'assessed_at' => now(),
            ]);

            foreach ($factors as $f) {
                RiskAssessmentFactor::create([
                    'risk_assessment_id' => $assessment->id,
                    'factor_key' => $f['key'],
                    'factor_label' => $f['label'],
                    'weight' => $f['weight'],
                    'raw_score' => $f['raw'],
                    'weighted_score' => $f['weighted'],
                    'is_missing_data' => $f['missing'],
                    'explanation' => $f['explanation'],
                ]);
            }

            $locked->update([
                'risk_score' => $finalScore,
                'priority_level' => $classification->value,
            ]);

            RiskScoreHistory::create([
                'incident_id' => $locked->id,
                'risk_assessment_id' => $assessment->id,
                'previous_score' => $previousScore,
                'new_score' => $finalScore,
                'previous_classification' => $previousClass,
                'new_classification' => $classification->value,
                'trigger_event' => $triggerEvent,
                'recorded_at' => now(),
            ]);

            $this->auditLogger->log(
                action: 'incident.risk_evaluated',
                actor: $actor,
                auditable: $assessment,
                oldValues: ['risk_score' => $previousScore, 'priority_level' => $previousClass],
                newValues: ['risk_score' => $finalScore, 'priority_level' => $classification->value],
                municipalityId: $locked->municipality_id,
            );

            return $assessment->load('factors');
        });
    }

    public function classifyScore(float $score, array $bands): PriorityLevel
    {
        foreach (['critical', 'very_high', 'high', 'moderate', 'low'] as $key) {
            $range = $bands[$key] ?? RiskFactorConfiguration::DEFAULT_BANDS[$key];
            if ($score >= (float) $range[0] && $score <= (float) $range[1]) {
                return PriorityLevel::from($key);
            }
        }

        return $score >= 80 ? PriorityLevel::CRITICAL : PriorityLevel::LOW;
    }

    private function scoreSafety(Incident $incident): array
    {
        $slug = $incident->category?->slug ?? '';
        $text = strtolower($incident->title . ' ' . $incident->description);

        $base = match ($slug) {
            'electrical-infrastructure-problems', 'bridge-damage', 'water-pipeline-leakage' => 75.0,
            'traffic-infrastructure-problems', 'waterlogging', 'drainage-blockage' => 60.0,
            'potholes', 'road-damage', 'broken-streetlights' => 50.0,
            default => 35.0,
        };

        $hazardKeywords = ['sparking', 'exposed', 'collapse', 'flood', 'contamination', 'live wire', 'sinkhole', 'injury', 'accident'];
        $hits = 0;
        foreach ($hazardKeywords as $kw) {
            if (str_contains($text, $kw)) {
                $hits++;
            }
        }

        $score = min(100.0, $base + ($hits * 12.0));

        return [
            'score' => $score,
            'explanation' => "Category baseline ({$base}) + {$hits} safety hazard indicator(s).",
        ];
    }

    private function scorePublicImpact(Incident $incident): array
    {
        $reportCount = 1 + $incident->linkedDuplicates->count();
        $score = min(100.0, 30.0 + (($reportCount - 1) * 15.0));

        $text = strtolower($incident->title . ' ' . $incident->description);
        if (str_contains($text, 'main') || str_contains($text, 'traffic') || str_contains($text, 'blocked') || str_contains($text, 'outage')) {
            $score = min(100.0, $score + 25.0);
        }

        return [
            'score' => $score,
            'explanation' => "Based on {$reportCount} linked citizen report(s) and service disruption indicators.",
        ];
    }

    private function scoreLocationImportance(Incident $incident): array
    {
        $text = strtolower(($incident->address ?? '') . ' ' . $incident->title . ' ' . $incident->description);
        $sensitive = ['school', 'hospital', 'clinic', 'station', 'highway', 'arterial', 'fire', 'emergency', 'plaza', 'market'];

        foreach ($sensitive as $kw) {
            if (str_contains($text, $kw)) {
                return [85.0, false];
            }
        }

        if (empty($incident->address)) {
            return [40.0, true];
        }

        return [50.0, false];
    }

    private function scoreIssueDuration(Incident $incident): array
    {
        $referenceTime = $incident->observed_at ?? $incident->submitted_at ?? $incident->created_at;
        if (! $referenceTime) {
            return [25.0, true];
        }

        $hours = max(0, $referenceTime->diffInHours(now()));
        $score = match (true) {
            $hours >= 168 => 90.0,
            $hours >= 72 => 70.0,
            $hours >= 24 => 45.0,
            default => 20.0,
        };

        return [$score, false];
    }

    private function scoreEmergencyPotential(Incident $incident): array
    {
        $slug = $incident->category?->slug ?? '';
        $text = strtolower($incident->title . ' ' . $incident->description);

        $score = match ($slug) {
            'electrical-infrastructure-problems', 'bridge-damage', 'water-pipeline-leakage', 'waterlogging' => 70.0,
            'traffic-infrastructure-problems', 'drainage-blockage' => 55.0,
            default => 30.0,
        };

        if (str_contains($text, 'urgent') || str_contains($text, 'rapid') || str_contains($text, 'spreading') || str_contains($text, 'danger')) {
            $score = min(100.0, $score + 25.0);
        }

        return [
            'score' => $score,
            'explanation' => 'Evaluated from failure escalation potential and urgency indicators.',
        ];
    }

    private function scoreVulnerability(Incident $incident): array
    {
        $asset = $incident->asset;
        if (! $asset) {
            return [35.0, true];
        }

        $score = match ($asset->condition) {
            AssetCondition::CRITICAL => 95.0,
            AssetCondition::POOR => 75.0,
            AssetCondition::FAIR => 50.0,
            AssetCondition::GOOD => 25.0,
            AssetCondition::EXCELLENT => 10.0,
        };

        return [$score, false];
    }
}
