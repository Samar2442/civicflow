<?php

namespace App\Services;

use App\Enums\IncidentStatus;
use App\Models\DuplicateCandidate;
use App\Models\DuplicateReview;
use App\Models\ImagePerceptualHash;
use App\Models\Incident;
use App\Models\IncidentRelationship;
use App\Models\RiskFactorConfiguration;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DuplicateDetectionService
{
    public function __construct(
        private readonly TextSimilarityService $textSimilarity,
        private readonly PerceptualHashService $perceptualHash,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * Scan for duplicate candidates for a given incident.
     *
     * @return Collection<int, DuplicateCandidate>
     */
    public function detectForIncident(Incident $incident): Collection
    {
        $incident->loadMissing('category');
        $category = $incident->category;
        $config = RiskFactorConfiguration::forMunicipality($incident->municipality_id);
        $weights = $config->duplicate_weights ?? RiskFactorConfiguration::DEFAULT_DUPLICATE_WEIGHTS;

        $windowHours = $category?->duplicate_window_hours ?? 72;
        $maxRadiusMeters = $category?->proximity_related_meters ?? 100;
        $sameMeters = $category?->proximity_same_meters ?? 20;
        $nearbyMeters = $category?->proximity_nearby_meters ?? 50;

        $unresolvedStatuses = [
            IncidentStatus::SUBMITTED->value,
            IncidentStatus::UNDER_VALIDATION->value,
            IncidentStatus::DUPLICATE_REVIEW->value,
            IncidentStatus::ACCEPTED->value,
            IncidentStatus::ASSIGNED->value,
            IncidentStatus::INSPECTION_PENDING->value,
            IncidentStatus::WORK_ORDER_PENDING->value,
            IncidentStatus::IN_PROGRESS->value,
            IncidentStatus::REOPENED->value,
        ];

        $candidates = Incident::query()
            ->select('incidents.*')
            ->selectRaw(
                'ST_Distance_Sphere(incidents.location, ST_SRID(POINT(?, ?), 4326)) AS distance_meters',
                [(float) $incident->longitude, (float) $incident->latitude]
            )
            ->where('incidents.municipality_id', $incident->municipality_id)
            ->where('incidents.id', '!=', $incident->id)
            ->where('incidents.is_duplicate', false)
            ->whereIn('incidents.status', $unresolvedStatuses)
            ->where('incidents.created_at', '>=', ($incident->created_at ?? now())->copy()->subHours($windowHours))
            ->where(function ($q) use ($incident, $maxRadiusMeters) {
                $q->whereRaw(
                    'ST_Distance_Sphere(incidents.location, ST_SRID(POINT(?, ?), 4326)) <= ?',
                    [(float) $incident->longitude, (float) $incident->latitude, $maxRadiusMeters]
                );
                if ($incident->asset_id) {
                    $q->orWhere('incidents.asset_id', $incident->asset_id);
                }
            })
            ->limit(25)
            ->get();

        $incomingHashes = ImagePerceptualHash::where('incident_id', $incident->id)
            ->where('is_generic_warning', false)
            ->pluck('hash_hex');

        $created = collect();

        foreach ($candidates as $existing) {
            $reasons = [];
            $distance = (float) ($existing->distance_meters ?? 9999);

            // A. Geographic proximity score (0-100)
            $geoScore = match (true) {
                $distance <= $sameMeters => 100.0,
                $distance <= $nearbyMeters => 75.0,
                $distance <= $maxRadiusMeters => 40.0,
                default => 0.0,
            };
            if ($geoScore > 0) {
                $reasons[] = sprintf('Within %.1fm of existing incident', $distance);
            }

            // B. Category similarity score (0-100)
            $categoryScore = 0.0;
            if ((int) $existing->category_id === (int) $incident->category_id) {
                $categoryScore = ($incident->subcategory && $existing->subcategory === $incident->subcategory) ? 100.0 : 80.0;
                $reasons[] = 'Matching incident category';
            } elseif ($incident->asset_id && (int) $existing->asset_id === (int) $incident->asset_id) {
                $categoryScore = 60.0;
                $reasons[] = 'References same infrastructure asset';
            }

            // C. Text similarity score (0-100)
            $textScore = $this->textSimilarity->similarityScore(
                $incident->title . ' ' . $incident->description,
                $existing->title . ' ' . $existing->description
            );
            if ($textScore >= 40) {
                $reasons[] = sprintf('Text similarity %.0f%%', $textScore);
            }

            // D. Image perceptual hash similarity (0-100)
            $imageScore = 0.0;
            if ($incomingHashes->isNotEmpty()) {
                $existingHashes = ImagePerceptualHash::where('incident_id', $existing->id)
                    ->where('is_generic_warning', false)
                    ->pluck('hash_hex');

                foreach ($incomingHashes as $hA) {
                    foreach ($existingHashes as $hB) {
                        $sim = $this->perceptualHash->similarityScore($hA, $hB);
                        if ($sim > $imageScore) {
                            $imageScore = $sim;
                        }
                    }
                }
                if ($imageScore >= 75) {
                    $reasons[] = sprintf('Visual evidence similarity %.0f%%', $imageScore);
                }
            }

            // E. Time proximity score (0-100)
            $hoursApart = abs(($incident->created_at ?? now())->diffInHours($existing->created_at ?? now()));
            $timeScore = round(max(0.0, (1 - ($hoursApart / max(1, $windowHours))) * 100), 2);

            // Prevent different-category incidents at the same spot from falsely scoring high
            if ($categoryScore === 0.0 && $textScore < 50.0) {
                continue;
            }

            $totalScore = round(
                ($geoScore * (float) ($weights['geo'] ?? 0.35))
                + ($categoryScore * (float) ($weights['category'] ?? 0.20))
                + ($textScore * (float) ($weights['text'] ?? 0.20))
                + ($imageScore * (float) ($weights['image'] ?? 0.20))
                + ($timeScore * (float) ($weights['time'] ?? 0.05)),
                2
            );

            $band = match (true) {
                $totalScore >= 80 => 'very_strong',
                $totalScore >= 60 => 'strong',
                $totalScore >= 40 => 'possible',
                default => 'low',
            };

            if ($totalScore < 20) {
                continue;
            }

            $record = DuplicateCandidate::updateOrCreate(
                [
                    'incident_id' => $incident->id,
                    'candidate_incident_id' => $existing->id,
                ],
                [
                    'municipality_id' => $incident->municipality_id,
                    'total_score' => $totalScore,
                    'confidence_band' => $band,
                    'geo_score' => $geoScore,
                    'category_score' => $categoryScore,
                    'text_score' => $textScore,
                    'image_score' => $imageScore,
                    'time_score' => $timeScore,
                    'distance_meters' => round($distance, 2),
                    'matching_reasons' => $reasons,
                ]
            );

            $created->push($record);
        }

        return $created;
    }

    /**
     * Authorized staff review of a duplicate candidate.
     *
     * @throws \DomainException
     */
    public function reviewCandidate(
        User $reviewer,
        DuplicateCandidate $candidate,
        string $decision,
        string $reason,
    ): DuplicateCandidate {
        return DB::transaction(function () use ($reviewer, $candidate, $decision, $reason): DuplicateCandidate {
            $incident = Incident::lockForUpdate()->findOrFail($candidate->incident_id);
            $target = Incident::lockForUpdate()->findOrFail($candidate->candidate_incident_id);

            if ($incident->id === $target->id) {
                throw new \DomainException('An incident cannot be linked as a duplicate of itself.');
            }

            if ($decision === 'confirmed_duplicate') {
                $this->assertNoCycle($incident->id, $target->id);

                $incident->update([
                    'canonical_incident_id' => $target->id,
                    'is_duplicate' => true,
                ]);

                IncidentRelationship::updateOrCreate(
                    [
                        'source_incident_id' => $incident->id,
                        'target_incident_id' => $target->id,
                        'relationship_type' => 'canonical_duplicate',
                    ],
                    [
                        'municipality_id' => $incident->municipality_id,
                        'created_by' => $reviewer->id,
                        'notes' => $reason,
                    ]
                );

                $candidate->update([
                    'status' => 'confirmed',
                    'reviewed_by' => $reviewer->id,
                    'reviewed_at' => now(),
                ]);
            } elseif ($decision === 'linked_related') {
                IncidentRelationship::updateOrCreate(
                    [
                        'source_incident_id' => $incident->id,
                        'target_incident_id' => $target->id,
                        'relationship_type' => 'related',
                    ],
                    [
                        'municipality_id' => $incident->municipality_id,
                        'created_by' => $reviewer->id,
                        'notes' => $reason,
                    ]
                );

                $candidate->update([
                    'status' => 'linked_related',
                    'reviewed_by' => $reviewer->id,
                    'reviewed_at' => now(),
                ]);
            } else {
                $candidate->update([
                    'status' => 'rejected',
                    'reviewed_by' => $reviewer->id,
                    'reviewed_at' => now(),
                ]);
            }

            DuplicateReview::create([
                'duplicate_candidate_id' => $candidate->id,
                'municipality_id' => $candidate->municipality_id,
                'reviewer_id' => $reviewer->id,
                'decision' => $decision,
                'reason' => $reason,
                'reviewed_at' => now(),
            ]);

            $this->auditLogger->log(
                action: 'incident.duplicate_reviewed',
                actor: $reviewer,
                auditable: $candidate,
                newValues: ['decision' => $decision, 'reason' => $reason],
                municipalityId: $candidate->municipality_id,
            );

            return $candidate->refresh();
        });
    }

    private function assertNoCycle(int $sourceId, int $targetId): void
    {
        $visited = [$sourceId];
        $currentId = $targetId;

        while ($currentId !== null) {
            if (in_array($currentId, $visited, true)) {
                throw new \DomainException('Circular canonical incident link detected.');
            }
            $visited[] = $currentId;
            $currentId = Incident::where('id', $currentId)->value('canonical_incident_id');
        }
    }
}
