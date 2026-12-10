<?php

namespace App\Services;

use App\Enums\IncidentStatus;
use App\Enums\InspectionStatus;
use App\Enums\RoleSlug;
use App\Models\Incident;
use App\Models\Inspection;
use App\Models\InspectionEvidence;
use App\Models\InspectionStatusHistory;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class InspectionService
{
    public function __construct(
        private readonly IncidentLifecycleService $incidentLifecycle,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function scopeForUser(Builder $query, User $user): Builder
    {
        if ($user->isSuperAdmin()) {
            return $query;
        }

        $query->where('inspections.municipality_id', $user->municipality_id);

        if ($user->hasRole(RoleSlug::DEPARTMENT_HEAD) && $user->department_id) {
            $query->where(function (Builder $q) use ($user) {
                $q->whereNull('inspections.department_id')
                    ->orWhere('inspections.department_id', $user->department_id);
            });
        }

        return $query;
    }

    public function schedule(User $actor, Incident $incident, array $data): Inspection
    {
        return DB::transaction(function () use ($actor, $incident, $data): Inspection {
            $ref = 'INS-' . now()->format('Y') . '-' . strtoupper(Str::random(6));
            $initialStatus = ! empty($data['inspector_id'])
                ? InspectionStatus::ASSIGNED
                : InspectionStatus::SCHEDULED;

            $inspection = Inspection::create([
                'reference_code' => $ref,
                'incident_id' => $incident->id,
                'asset_id' => $incident->asset_id,
                'municipality_id' => $incident->municipality_id,
                'ward_id' => $incident->ward_id,
                'department_id' => $data['department_id'] ?? $incident->department_id,
                'scheduled_by' => $actor->id,
                'inspector_id' => $data['inspector_id'] ?? null,
                'status' => $initialStatus->value,
                'scheduled_at' => $data['scheduled_at'] ?? now(),
                'latitude' => $incident->latitude,
                'longitude' => $incident->longitude,
                'description' => $data['description'] ?? null,
            ]);

            InspectionStatusHistory::create([
                'inspection_id' => $inspection->id,
                'acted_by' => $actor->id,
                'previous_status' => null,
                'new_status' => $initialStatus->value,
                'reason' => 'Inspection scheduled',
                'recorded_at' => now(),
            ]);

            if ($incident->status->canTransitionTo(IncidentStatus::INSPECTION_PENDING)) {
                $this->incidentLifecycle->transition(
                    actor: $actor,
                    incident: $incident,
                    newStatus: IncidentStatus::INSPECTION_PENDING,
                    reason: "Inspection {$ref} scheduled",
                );
            }

            $this->auditLogger->log(
                action: 'inspection.scheduled',
                actor: $actor,
                auditable: $inspection,
                newValues: ['reference_code' => $ref, 'inspector_id' => $inspection->inspector_id],
                municipalityId: $inspection->municipality_id,
            );

            return $inspection;
        });
    }

    public function submitFindings(User $inspector, Inspection $inspection, array $data, array $files = []): Inspection
    {
        if (! $inspection->status->canTransitionTo(InspectionStatus::AWAITING_REVIEW)) {
            throw new \DomainException("Inspection cannot be submitted from status '{$inspection->status->value}'.");
        }

        return DB::transaction(function () use ($inspector, $inspection, $data, $files): Inspection {
            $prev = $inspection->status;

            $inspection->update([
                'inspector_id' => $inspection->inspector_id ?? $inspector->id,
                'status' => InspectionStatus::AWAITING_REVIEW->value,
                'inspected_at' => $data['inspected_at'] ?? now(),
                'observed_condition' => $data['observed_condition'],
                'safety_assessment' => $data['safety_assessment'],
                'damage_severity' => $data['damage_severity'],
                'description' => $data['description'],
                'recommended_action' => $data['recommended_action'],
                'estimated_repair_cost_cents' => isset($data['estimated_repair_cost'])
                    ? (int) round(((float) $data['estimated_repair_cost']) * 100)
                    : null,
                'required_materials' => $data['required_materials'] ?? [],
                'follow_up_required' => (bool) ($data['follow_up_required'] ?? false),
            ]);

            foreach ($files as $file) {
                if ($file instanceof UploadedFile) {
                    $ext = strtolower($file->getClientOriginalExtension() ?: 'bin');
                    $path = $file->storeAs(
                        sprintf('inspections/%d/%d', $inspection->municipality_id, $inspection->id),
                        Str::uuid()->toString() . '.' . $ext,
                        'local'
                    );

                    InspectionEvidence::create([
                        'inspection_id' => $inspection->id,
                        'municipality_id' => $inspection->municipality_id,
                        'uploaded_by' => $inspector->id,
                        'disk' => 'local',
                        'path' => $path,
                        'original_name' => basename($file->getClientOriginalName()),
                        'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
                        'size_bytes' => $file->getSize(),
                        'evidence_type' => str_starts_with((string) $file->getMimeType(), 'image/') ? 'photo' : 'document',
                    ]);
                }
            }

            InspectionStatusHistory::create([
                'inspection_id' => $inspection->id,
                'acted_by' => $inspector->id,
                'previous_status' => $prev->value,
                'new_status' => InspectionStatus::AWAITING_REVIEW->value,
                'reason' => 'Field findings submitted for review',
                'recorded_at' => now(),
            ]);

            $this->auditLogger->log(
                action: 'inspection.submitted',
                actor: $inspector,
                auditable: $inspection,
                municipalityId: $inspection->municipality_id,
            );

            return $inspection->refresh();
        });
    }

    public function review(User $reviewer, Inspection $inspection, InspectionStatus $decision, ?string $notes = null): Inspection
    {
        if ((int) $inspection->inspector_id === (int) $reviewer->id) {
            throw new \DomainException('Inspectors cannot review or approve their own inspection.');
        }

        if (! in_array($decision, [InspectionStatus::APPROVED, InspectionStatus::REJECTED, InspectionStatus::REINSPECTION_REQUIRED], true)) {
            throw new \DomainException('Invalid inspection review decision.');
        }

        if (! $inspection->status->canTransitionTo($decision)) {
            throw new \DomainException("Cannot transition inspection from '{$inspection->status->value}' to '{$decision->value}'.");
        }

        return DB::transaction(function () use ($reviewer, $inspection, $decision, $notes): Inspection {
            $prev = $inspection->status;

            $inspection->update([
                'status' => $decision->value,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'review_notes' => $notes,
            ]);

            InspectionStatusHistory::create([
                'inspection_id' => $inspection->id,
                'acted_by' => $reviewer->id,
                'previous_status' => $prev->value,
                'new_status' => $decision->value,
                'reason' => $notes ?? 'Inspection reviewed',
                'recorded_at' => now(),
            ]);

            if ($decision === InspectionStatus::APPROVED && $inspection->incident->status->canTransitionTo(IncidentStatus::WORK_ORDER_PENDING)) {
                $this->incidentLifecycle->transition(
                    actor: $reviewer,
                    incident: $inspection->incident,
                    newStatus: IncidentStatus::WORK_ORDER_PENDING,
                    reason: "Inspection {$inspection->reference_code} approved",
                );
            }

            $this->auditLogger->log(
                action: 'inspection.reviewed',
                actor: $reviewer,
                auditable: $inspection,
                oldValues: ['status' => $prev->value],
                newValues: ['status' => $decision->value],
                municipalityId: $inspection->municipality_id,
            );

            return $inspection->refresh();
        });
    }
}
