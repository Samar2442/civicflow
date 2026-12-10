<?php

namespace App\Services;

use App\Enums\ContractorVerificationStatus;
use App\Enums\IncidentStatus;
use App\Enums\RoleSlug;
use App\Enums\WorkOrderStatus;
use App\Models\AssetMaintenanceHistory;
use App\Models\Contractor;
use App\Models\Incident;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderApproval;
use App\Models\WorkOrderEvidence;
use App\Models\WorkOrderStatusHistory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WorkOrderLifecycleService
{
    public function __construct(
        private readonly IncidentLifecycleService $incidentLifecycle,
        private readonly ContractorPerformanceService $performanceService,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function scopeForUser(Builder $query, User $user): Builder
    {
        if ($user->isSuperAdmin()) {
            return $query;
        }

        $query->where('work_orders.municipality_id', $user->municipality_id);

        if ($user->hasRole(RoleSlug::CONTRACTOR)) {
            $query->whereHas('contractor', fn (Builder $q) => $q->where('user_id', $user->id));
        } elseif ($user->hasRole(RoleSlug::DEPARTMENT_HEAD) && $user->department_id) {
            $query->where('work_orders.department_id', $user->department_id);
        }

        return $query;
    }

    public function create(User $actor, Incident $incident, array $data): WorkOrder
    {
        return DB::transaction(function () use ($actor, $incident, $data): WorkOrder {
            $ref = 'WO-' . now()->format('Y') . '-' . strtoupper(Str::random(6));
            $initialStatus = ! empty($data['submit_for_approval'])
                ? WorkOrderStatus::PENDING_APPROVAL
                : WorkOrderStatus::DRAFT;

            $wo = WorkOrder::create([
                'reference_code' => $ref,
                'incident_id' => $incident->id,
                'asset_id' => $data['asset_id'] ?? $incident->asset_id,
                'inspection_id' => $data['inspection_id'] ?? null,
                'municipality_id' => $incident->municipality_id,
                'ward_id' => $incident->ward_id,
                'department_id' => $data['department_id'] ?? $incident->department_id,
                'created_by' => $actor->id,
                'budget_id' => $data['budget_id'] ?? null,
                'title' => $data['title'],
                'description' => $data['description'],
                'scope_of_work' => $data['scope_of_work'] ?? null,
                'priority' => $data['priority'] ?? $incident->priority_level->value,
                'status' => $initialStatus->value,
                'estimated_cost_cents' => (int) round(((float) ($data['estimated_cost'] ?? 0)) * 100),
                'planned_start_date' => $data['planned_start_date'] ?? null,
                'expected_completion_date' => $data['expected_completion_date'] ?? null,
                'required_materials' => $data['required_materials'] ?? [],
                'required_equipment' => $data['required_equipment'] ?? [],
            ]);

            WorkOrderStatusHistory::create([
                'work_order_id' => $wo->id,
                'acted_by' => $actor->id,
                'previous_status' => null,
                'new_status' => $initialStatus->value,
                'reason' => 'Work order created',
                'recorded_at' => now(),
            ]);

            $this->auditLogger->log(
                action: 'work_order.created',
                actor: $actor,
                auditable: $wo,
                newValues: ['reference_code' => $ref, 'status' => $initialStatus->value],
                municipalityId: $wo->municipality_id,
            );

            return $wo;
        });
    }

    public function approveOrReject(
        User $approver,
        WorkOrder $workOrder,
        string $decision,
        string $approvalLevel = 'department_head',
        ?int $approvedAmountCents = null,
        ?string $notes = null,
    ): WorkOrder {
        if ((int) $workOrder->created_by === (int) $approver->id) {
            throw new \DomainException('Users cannot approve their own work order.');
        }

        $targetStatus = $decision === 'approved' ? WorkOrderStatus::AWAITING_ASSIGNMENT : WorkOrderStatus::CANCELLED;
        if (! $workOrder->status->canTransitionTo($targetStatus)) {
            throw new \DomainException("Cannot {$decision} work order from status '{$workOrder->status->value}'.");
        }

        return DB::transaction(function () use ($approver, $workOrder, $decision, $approvalLevel, $approvedAmountCents, $notes, $targetStatus): WorkOrder {
            $prev = $workOrder->status;
            $amount = $approvedAmountCents ?? $workOrder->estimated_cost_cents;

            WorkOrderApproval::create([
                'work_order_id' => $workOrder->id,
                'municipality_id' => $workOrder->municipality_id,
                'approver_id' => $approver->id,
                'approval_level' => $approvalLevel,
                'decision' => $decision,
                'approved_amount_cents' => $amount,
                'notes' => $notes,
                'decided_at' => now(),
            ]);

            $workOrder->update([
                'status' => $targetStatus->value,
                'approved_cost_cents' => $decision === 'approved' ? $amount : null,
            ]);

            WorkOrderStatusHistory::create([
                'work_order_id' => $workOrder->id,
                'acted_by' => $approver->id,
                'previous_status' => $prev->value,
                'new_status' => $targetStatus->value,
                'reason' => "Work order {$decision} ({$approvalLevel})",
                'notes' => $notes,
                'recorded_at' => now(),
            ]);

            $this->auditLogger->log(
                action: "work_order.{$decision}",
                actor: $approver,
                auditable: $workOrder,
                newValues: ['approved_amount_cents' => $amount],
                municipalityId: $workOrder->municipality_id,
            );

            return $workOrder->refresh();
        });
    }

    public function assignContractor(User $actor, WorkOrder $workOrder, Contractor $contractor): WorkOrder
    {
        if ($contractor->verification_status !== ContractorVerificationStatus::VERIFIED) {
            throw new \DomainException('Only verified contractors can be assigned to work orders.');
        }

        if ((int) $contractor->municipality_id !== (int) $workOrder->municipality_id) {
            throw new \DomainException('Contractor must belong to the same municipality.');
        }

        if (! $workOrder->status->canTransitionTo(WorkOrderStatus::ASSIGNED)) {
            throw new \DomainException("Work order must be approved before contractor assignment (current: {$workOrder->status->value}).");
        }

        return DB::transaction(function () use ($actor, $workOrder, $contractor): WorkOrder {
            $prev = $workOrder->status;

            $workOrder->update([
                'contractor_id' => $contractor->id,
                'status' => WorkOrderStatus::ASSIGNED->value,
            ]);

            WorkOrderStatusHistory::create([
                'work_order_id' => $workOrder->id,
                'acted_by' => $actor->id,
                'previous_status' => $prev->value,
                'new_status' => WorkOrderStatus::ASSIGNED->value,
                'reason' => "Assigned to contractor {$contractor->business_name}",
                'recorded_at' => now(),
            ]);

            $this->auditLogger->log(
                action: 'work_order.assigned',
                actor: $actor,
                auditable: $workOrder,
                newValues: ['contractor_id' => $contractor->id],
                municipalityId: $workOrder->municipality_id,
            );

            return $workOrder->refresh();
        });
    }

    public function contractorRespond(User $contractorUser, WorkOrder $workOrder, bool $accept, ?string $reason = null): WorkOrder
    {
        $target = $accept ? WorkOrderStatus::ACCEPTED_BY_CONTRACTOR : WorkOrderStatus::AWAITING_ASSIGNMENT;
        if (! $workOrder->status->canTransitionTo($target)) {
            throw new \DomainException("Cannot respond to work order in status '{$workOrder->status->value}'.");
        }

        return DB::transaction(function () use ($contractorUser, $workOrder, $accept, $reason, $target): WorkOrder {
            $prev = $workOrder->status;
            $updates = ['status' => $target->value];
            if (! $accept) {
                $updates['contractor_id'] = null;
            }
            $workOrder->update($updates);

            WorkOrderStatusHistory::create([
                'work_order_id' => $workOrder->id,
                'acted_by' => $contractorUser->id,
                'previous_status' => $prev->value,
                'new_status' => $target->value,
                'reason' => $accept ? 'Accepted by contractor' : ('Rejected by contractor: ' . ($reason ?? 'No reason')),
                'recorded_at' => now(),
            ]);

            $this->auditLogger->log(
                action: $accept ? 'work_order.accepted' : 'work_order.rejected_by_contractor',
                actor: $contractorUser,
                auditable: $workOrder,
                metadata: ['reason' => $reason],
                municipalityId: $workOrder->municipality_id,
            );

            return $workOrder->refresh();
        });
    }

    public function startWork(User $contractorUser, WorkOrder $workOrder): WorkOrder
    {
        if (! $workOrder->status->canTransitionTo(WorkOrderStatus::IN_PROGRESS)) {
            throw new \DomainException("Work cannot start from status '{$workOrder->status->value}'.");
        }

        return DB::transaction(function () use ($contractorUser, $workOrder): WorkOrder {
            $prev = $workOrder->status;
            $workOrder->update([
                'status' => WorkOrderStatus::IN_PROGRESS->value,
                'actual_started_at' => $workOrder->actual_started_at ?? now(),
            ]);

            WorkOrderStatusHistory::create([
                'work_order_id' => $workOrder->id,
                'acted_by' => $contractorUser->id,
                'previous_status' => $prev->value,
                'new_status' => WorkOrderStatus::IN_PROGRESS->value,
                'reason' => 'Contractor commenced work',
                'recorded_at' => now(),
            ]);

            if ($workOrder->incident && $workOrder->incident->status->canTransitionTo(IncidentStatus::IN_PROGRESS)) {
                $this->incidentLifecycle->transition(
                    actor: $contractorUser,
                    incident: $workOrder->incident,
                    newStatus: IncidentStatus::IN_PROGRESS,
                    reason: "Work order {$workOrder->reference_code} in progress",
                );
            }

            $this->auditLogger->log(
                action: 'work_order.started',
                actor: $contractorUser,
                auditable: $workOrder,
                municipalityId: $workOrder->municipality_id,
            );

            return $workOrder->refresh();
        });
    }

    public function storeEvidence(User $actor, WorkOrder $workOrder, UploadedFile $file, string $stage, string $title): WorkOrderEvidence
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: 'bin');
        $path = $file->storeAs(
            sprintf('work_orders/%d/%d/%s', $workOrder->municipality_id, $workOrder->id, $stage),
            Str::uuid()->toString() . '.' . $ext,
            'local'
        );

        return WorkOrderEvidence::create([
            'work_order_id' => $workOrder->id,
            'municipality_id' => $workOrder->municipality_id,
            'uploaded_by' => $actor->id,
            'stage' => $stage,
            'title' => $title,
            'disk' => 'local',
            'path' => $path,
            'original_name' => basename($file->getClientOriginalName()),
            'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
            'size_bytes' => $file->getSize(),
        ]);
    }

    public function submitCompletion(User $contractorUser, WorkOrder $workOrder, array $data): WorkOrder
    {
        if (! $workOrder->status->canTransitionTo(WorkOrderStatus::WORK_SUBMITTED)) {
            throw new \DomainException("Cannot submit completion from status '{$workOrder->status->value}'.");
        }

        return DB::transaction(function () use ($contractorUser, $workOrder, $data): WorkOrder {
            $prev = $workOrder->status;
            $workOrder->update([
                'status' => WorkOrderStatus::WORK_SUBMITTED->value,
                'completion_notes' => $data['completion_notes'],
                'actual_completed_at' => $data['actual_completed_at'] ?? now(),
                'actual_cost_cents' => isset($data['actual_cost'])
                    ? (int) round(((float) $data['actual_cost']) * 100)
                    : $workOrder->actual_cost_cents,
                'material_usage' => $data['material_usage'] ?? [],
                'contractor_declaration' => (bool) ($data['contractor_declaration'] ?? true),
            ]);

            WorkOrderStatusHistory::create([
                'work_order_id' => $workOrder->id,
                'acted_by' => $contractorUser->id,
                'previous_status' => $prev->value,
                'new_status' => WorkOrderStatus::WORK_SUBMITTED->value,
                'reason' => 'Contractor submitted completed work for verification',
                'recorded_at' => now(),
            ]);

            $this->auditLogger->log(
                action: 'work_order.completion_submitted',
                actor: $contractorUser,
                auditable: $workOrder,
                municipalityId: $workOrder->municipality_id,
            );

            return $workOrder->refresh();
        });
    }

    public function verifyCompletion(User $officer, WorkOrder $workOrder, bool $approved, string $notes): WorkOrder
    {
        if ($workOrder->contractor && (int) $workOrder->contractor->user_id === (int) $officer->id) {
            throw new \DomainException('Contractors cannot verify or approve their own work.');
        }

        $target = $approved ? WorkOrderStatus::COMPLETED : WorkOrderStatus::REWORK_REQUIRED;
        if (! $workOrder->status->canTransitionTo($target)) {
            throw new \DomainException("Cannot verify work order in status '{$workOrder->status->value}'.");
        }

        return DB::transaction(function () use ($officer, $workOrder, $approved, $notes, $target): WorkOrder {
            $prev = $workOrder->status;
            $updates = [
                'status' => $target->value,
                'verified_by' => $officer->id,
                'verified_at' => now(),
                'verification_notes' => $notes,
            ];

            if (! $approved) {
                $updates['rework_count'] = $workOrder->rework_count + 1;
            }

            $workOrder->update($updates);

            WorkOrderStatusHistory::create([
                'work_order_id' => $workOrder->id,
                'acted_by' => $officer->id,
                'previous_status' => $prev->value,
                'new_status' => $target->value,
                'reason' => $approved ? 'Work verified and approved' : 'Rework required',
                'notes' => $notes,
                'recorded_at' => now(),
            ]);

            if ($approved) {
                if ($workOrder->asset_id) {
                    AssetMaintenanceHistory::create([
                        'asset_id' => $workOrder->asset_id,
                        'municipality_id' => $workOrder->municipality_id,
                        'department_id' => $workOrder->department_id,
                        'contractor_user_id' => $workOrder->contractor?->user_id,
                        'recorded_by' => $officer->id,
                        'maintenance_type' => 'Work Order ' . $workOrder->reference_code,
                        'description' => $workOrder->completion_notes ?? $workOrder->description,
                        'started_at' => $workOrder->actual_started_at?->toDateString() ?? now()->toDateString(),
                        'completed_at' => $workOrder->actual_completed_at?->toDateString() ?? now()->toDateString(),
                        'cost' => $workOrder->actual_cost_cents !== null ? ($workOrder->actual_cost_cents / 100) : null,
                    ]);
                }

                if ($workOrder->incident && $workOrder->incident->status->canTransitionTo(IncidentStatus::RESOLVED)) {
                    $this->incidentLifecycle->transition(
                        actor: $officer,
                        incident: $workOrder->incident,
                        newStatus: IncidentStatus::RESOLVED,
                        reason: "Work order {$workOrder->reference_code} verified complete",
                    );
                }

                if ($workOrder->contractor) {
                    $this->performanceService->recalculate($workOrder->contractor, $workOrder);
                }
            }

            $this->auditLogger->log(
                action: $approved ? 'work_order.verified_completed' : 'work_order.rework_required',
                actor: $officer,
                auditable: $workOrder,
                metadata: ['notes' => $notes],
                municipalityId: $workOrder->municipality_id,
            );

            return $workOrder->refresh();
        });
    }
}
