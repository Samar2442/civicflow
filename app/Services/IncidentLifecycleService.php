<?php

namespace App\Services;

use App\Enums\IncidentStatus;
use App\Models\Incident;
use App\Models\IncidentStatusHistory;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class IncidentLifecycleService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @throws \DomainException
     */
    public function transition(
        User $actor,
        Incident $incident,
        IncidentStatus $newStatus,
        ?string $reason = null,
        ?string $notes = null,
    ): Incident {
        $currentStatus = $incident->status;

        if ($currentStatus === $newStatus) {
            return $incident;
        }

        if (! $currentStatus->canTransitionTo($newStatus)) {
            throw new \DomainException(
                "Invalid incident status transition from '{$currentStatus->value}' to '{$newStatus->value}'."
            );
        }

        return DB::transaction(function () use ($actor, $incident, $currentStatus, $newStatus, $reason, $notes): Incident {
            $updates = ['status' => $newStatus->value];

            if ($newStatus === IncidentStatus::SUBMITTED && ! $incident->submitted_at) {
                $updates['submitted_at'] = now();
            }
            if ($newStatus === IncidentStatus::RESOLVED) {
                $updates['resolved_at'] = now();
            }
            if ($newStatus === IncidentStatus::CLOSED) {
                $updates['closed_at'] = now();
            }

            $incident->update($updates);

            IncidentStatusHistory::create([
                'incident_id' => $incident->id,
                'acted_by' => $actor->id,
                'previous_status' => $currentStatus->value,
                'new_status' => $newStatus->value,
                'reason' => $reason,
                'notes' => $notes,
                'recorded_at' => now(),
            ]);

            $this->auditLogger->log(
                action: 'incident.status_changed',
                actor: $actor,
                auditable: $incident,
                oldValues: ['status' => $currentStatus->value],
                newValues: ['status' => $newStatus->value],
                metadata: ['reason' => $reason],
                municipalityId: $incident->municipality_id,
            );

            return $incident->refresh();
        });
    }
}
