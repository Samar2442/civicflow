<?php

namespace App\Services;

use App\Enums\IncidentStatus;
use App\Enums\PriorityLevel;
use App\Enums\RoleSlug;
use App\Jobs\ProcessIncidentIntelligenceJob;
use App\Models\Incident;
use App\Models\IncidentAssignment;
use App\Models\IncidentComment;
use App\Models\IncidentFeedback;
use App\Models\IncidentReport;
use App\Models\IncidentStatusHistory;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class IncidentService
{
    public function __construct(
        private readonly IncidentEvidenceService $evidenceService,
        private readonly IncidentLifecycleService $lifecycleService,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function scopeForUser(Builder $query, User $user): Builder
    {
        if ($user->isSuperAdmin()) {
            return $query;
        }

        $query->where('incidents.municipality_id', $user->municipality_id);

        if ($user->hasRole(RoleSlug::CITIZEN)) {
            $query->where(function (Builder $q) use ($user) {
                $q->where('incidents.reporter_id', $user->id)
                    ->orWhereHas('reports', fn (Builder $sub) => $sub->where('citizen_id', $user->id));
            });
        } elseif ($user->hasRole(RoleSlug::CONTRACTOR)) {
            $query->whereRaw('1 = 0');
        } elseif ($user->hasRole(RoleSlug::DEPARTMENT_HEAD) && $user->department_id) {
            $query->where(function (Builder $q) use ($user) {
                $q->whereNull('incidents.department_id')
                    ->orWhere('incidents.department_id', $user->department_id);
            });
        }

        return $query;
    }

    public function generateReferenceCode(): string
    {
        $year = (int) now()->format('Y');

        $seqRow = DB::table('incident_sequences')->where('year', $year)->lockForUpdate()->first();
        if (! $seqRow) {
            DB::table('incident_sequences')->insertOrIgnore(['year' => $year, 'last_number' => 0]);
            $seqRow = DB::table('incident_sequences')->where('year', $year)->lockForUpdate()->first();
        }

        $next = ((int) $seqRow->last_number) + 1;
        DB::table('incident_sequences')->where('year', $year)->update(['last_number' => $next]);

        return sprintf('CVF-%d-%06d', $year, $next);
    }

    public function submitReport(User $citizen, array $data, array $files = []): Incident
    {
        return DB::transaction(function () use ($citizen, $data, $files): Incident {
            $referenceCode = $this->generateReferenceCode();
            $lat = (float) $data['latitude'];
            $lng = (float) $data['longitude'];
            $isDraft = (bool) ($data['save_as_draft'] ?? false);
            $status = $isDraft ? IncidentStatus::DRAFT : IncidentStatus::SUBMITTED;

            $incident = Incident::create([
                'reference_code' => $referenceCode,
                'municipality_id' => $data['municipality_id'],
                'ward_id' => $data['ward_id'],
                'category_id' => $data['category_id'],
                'subcategory' => $data['subcategory'] ?? null,
                'asset_id' => $data['asset_id'] ?? null,
                'reporter_id' => $citizen->id,
                'title' => $data['title'],
                'description' => $data['description'],
                'status' => $status->value,
                'priority_level' => PriorityLevel::MODERATE->value,
                'latitude' => $lat,
                'longitude' => $lng,
                'location' => DB::raw(sprintf('ST_SRID(POINT(%.7F, %.7F), 4326)', $lng, $lat)),
                'address' => $data['address'] ?? null,
                'observed_at' => $data['observed_at'] ?? now(),
                'reporter_phone' => $data['reporter_phone'] ?? $citizen->phone,
                'reporter_email' => $data['reporter_email'] ?? $citizen->email,
                'consent_accepted' => (bool) ($data['consent_accepted'] ?? true),
                'submitted_at' => $isDraft ? null : now(),
            ]);

            $report = IncidentReport::create([
                'incident_id' => $incident->id,
                'citizen_id' => $citizen->id,
                'title' => $incident->title,
                'description' => $incident->description,
                'latitude' => $lat,
                'longitude' => $lng,
                'is_primary' => true,
                'submitted_at' => now(),
            ]);

            IncidentStatusHistory::create([
                'incident_id' => $incident->id,
                'acted_by' => $citizen->id,
                'previous_status' => null,
                'new_status' => $status->value,
                'reason' => $isDraft ? 'Saved as draft' : 'Citizen incident report submitted',
                'recorded_at' => now(),
            ]);

            foreach ($files as $file) {
                if ($file) {
                    $this->evidenceService->store($citizen, $incident, $file, $report);
                }
            }

            $this->auditLogger->log(
                action: 'incident.submitted',
                actor: $citizen,
                auditable: $incident,
                newValues: ['reference_code' => $referenceCode, 'status' => $status->value],
                municipalityId: $incident->municipality_id,
            );

            if (! $isDraft) {
                ProcessIncidentIntelligenceJob::dispatch($incident->id, 'incident_submitted')->afterCommit();
            }

            return $incident->refresh();
        });
    }

    public function assignDepartment(
        User $actor,
        Incident $incident,
        int $departmentId,
        ?int $assignedToUserId = null,
        ?string $notes = null,
    ): IncidentAssignment {
        return DB::transaction(function () use ($actor, $incident, $departmentId, $assignedToUserId, $notes): IncidentAssignment {
            $incident->update(['department_id' => $departmentId]);

            $assignment = IncidentAssignment::create([
                'incident_id' => $incident->id,
                'municipality_id' => $incident->municipality_id,
                'department_id' => $departmentId,
                'assigned_by' => $actor->id,
                'assigned_to' => $assignedToUserId,
                'notes' => $notes,
                'assigned_at' => now(),
            ]);

            if ($incident->status->canTransitionTo(IncidentStatus::ASSIGNED)) {
                $this->lifecycleService->transition(
                    actor: $actor,
                    incident: $incident,
                    newStatus: IncidentStatus::ASSIGNED,
                    reason: 'Assigned to department',
                    notes: $notes,
                );
            }

            $this->auditLogger->log(
                action: 'incident.assigned',
                actor: $actor,
                auditable: $assignment,
                newValues: ['department_id' => $departmentId, 'assigned_to' => $assignedToUserId],
                municipalityId: $incident->municipality_id,
            );

            return $assignment;
        });
    }

    public function addComment(User $actor, Incident $incident, string $body, bool $isInternal = false): IncidentComment
    {
        $comment = IncidentComment::create([
            'incident_id' => $incident->id,
            'user_id' => $actor->id,
            'body' => $body,
            'is_internal' => $isInternal,
        ]);

        $this->auditLogger->log(
            action: $isInternal ? 'incident.internal_note_added' : 'incident.comment_added',
            actor: $actor,
            auditable: $comment,
            municipalityId: $incident->municipality_id,
        );

        return $comment;
    }

    public function submitFeedback(User $citizen, Incident $incident, array $data): IncidentFeedback
    {
        return DB::transaction(function () use ($citizen, $incident, $data): IncidentFeedback {
            $feedback = IncidentFeedback::updateOrCreate(
                ['incident_id' => $incident->id, 'citizen_id' => $citizen->id],
                [
                    'is_resolved_satisfactorily' => (bool) $data['is_resolved_satisfactorily'],
                    'rating' => (int) $data['rating'],
                    'comment' => $data['comment'] ?? null,
                    'submitted_at' => now(),
                ]
            );

            if (! $feedback->is_resolved_satisfactorily && $incident->status->canTransitionTo(IncidentStatus::REOPENED)) {
                $this->lifecycleService->transition(
                    actor: $citizen,
                    incident: $incident,
                    newStatus: IncidentStatus::REOPENED,
                    reason: 'Citizen reported issue not resolved satisfactorily',
                    notes: $feedback->comment,
                );
            } elseif ($feedback->is_resolved_satisfactorily && $incident->status->canTransitionTo(IncidentStatus::CLOSED)) {
                $this->lifecycleService->transition(
                    actor: $citizen,
                    incident: $incident,
                    newStatus: IncidentStatus::CLOSED,
                    reason: 'Citizen confirmed satisfactory resolution',
                );
            }

            $this->auditLogger->log(
                action: 'incident.feedback_submitted',
                actor: $citizen,
                auditable: $feedback,
                newValues: ['rating' => $feedback->rating, 'satisfied' => $feedback->is_resolved_satisfactorily],
                municipalityId: $incident->municipality_id,
            );

            return $feedback;
        });
    }
}
