<?php

namespace App\Jobs;

use App\Models\Incident;
use App\Services\DuplicateDetectionService;
use App\Services\PerceptualHashService;
use App\Services\RiskScoringService;
use App\Services\SlaService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessIncidentIntelligenceJob implements ShouldBeUnique, ShouldQueue
{
    use InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public array $backoff = [10, 30, 60];

    public function __construct(
        public readonly int $incidentId,
        public readonly string $triggerEvent = 'incident_submitted',
    ) {}

    public function uniqueId(): string
    {
        return "incident-intel-{$this->incidentId}-{$this->triggerEvent}";
    }

    public function handle(
        PerceptualHashService $hashService,
        DuplicateDetectionService $duplicateService,
        RiskScoringService $riskService,
        SlaService $slaService,
    ): void {
        $incident = Incident::with('evidence')->find($this->incidentId);
        if (! $incident) {
            return;
        }

        // 1. Compute perceptual hashes for any image evidence not yet hashed
        foreach ($incident->evidence as $evidence) {
            if ($evidence->evidence_type === 'image') {
                $hashService->computeAndStoreForEvidence($evidence);
            }
        }

        // 2. Detect duplicate candidates (idempotent updateOrCreate)
        $duplicateService->detectForIncident($incident);

        // 3. Evaluate risk score (idempotent or skip if already evaluated for this exact trigger in same job)
        $alreadyEvaluated = $incident->riskAssessments()
            ->where('trigger_event', $this->triggerEvent)
            ->exists();

        if (! $alreadyEvaluated) {
            $riskService->evaluate($incident, $this->triggerEvent);
        }

        // 4. Start SLA tracking (idempotent; never resets on reassignment)
        $slaService->startTracking($incident);
    }
}
