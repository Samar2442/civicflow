<?php

namespace App\Services;

use App\Enums\RoleSlug;
use App\Models\Department;
use App\Models\Incident;
use App\Models\Inspection;
use App\Models\ResourceAllocationRecommendation;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ResourceAllocationService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function generateRecommendations(int $municipalityId): Collection
    {
        $incidents = Incident::query()
            ->where('municipality_id', $municipalityId)
            ->whereIn('status', ['submitted', 'accepted', 'assigned', 'inspection_pending', 'work_order_pending'])
            ->whereDoesntHave('riskAssessments', fn ($q) => $q->where('final_score', '<', 0))
            ->orderByDesc('risk_score')
            ->limit(25)
            ->get();

        $officers = User::query()
            ->where('municipality_id', $municipalityId)
            ->where('is_active', true)
            ->whereHas('roles', fn ($q) => $q->where('slug', RoleSlug::FIELD_OFFICER->value))
            ->get();

        $defaultDepartment = Department::where('municipality_id', $municipalityId)->where('is_active', true)->first();

        $created = collect();

        foreach ($incidents as $incident) {
            $alreadyPending = ResourceAllocationRecommendation::where('incident_id', $incident->id)
                ->where('approval_status', 'pending')
                ->exists();

            if ($alreadyPending) {
                continue;
            }

            $selectedOfficer = $officers
                ->sortBy(fn (User $officer) => Inspection::where('inspector_id', $officer->id)
                    ->whereIn('status', ['scheduled', 'assigned', 'in_progress'])
                    ->count())
                ->first();

            $activeOfficerLoad = $selectedOfficer
                ? Inspection::where('inspector_id', $selectedOfficer->id)
                    ->whereIn('status', ['scheduled', 'assigned', 'in_progress'])
                    ->count()
                : 0;

            $recommendedDeptId = $incident->department_id ?? $defaultDepartment?->id;

            $rec = ResourceAllocationRecommendation::create([
                'municipality_id' => $municipalityId,
                'incident_id' => $incident->id,
                'original_department_id' => $incident->department_id,
                'recommended_department_id' => $recommendedDeptId,
                'recommended_officer_id' => $selectedOfficer?->id,
                'rationale' => $selectedOfficer
                    ? "Recommended {$selectedOfficer->name} (active workload: {$activeOfficerLoad} inspections) for risk score {$incident->risk_score}."
                    : "Recommended department allocation for risk score {$incident->risk_score}; no active field officer available.",
                'factors' => [
                    'incident_risk_score' => (float) ($incident->risk_score ?? 0),
                    'priority_level' => $incident->priority_level?->value ?? $incident->priority_level,
                    'selected_officer_active_inspections' => $activeOfficerLoad,
                    'requires_human_approval' => true,
                ],
                'approval_status' => 'pending',
            ]);

            $created->push($rec);
        }

        return $created;
    }

    public function decide(
        User $approver,
        ResourceAllocationRecommendation $recommendation,
        string $decision,
        ?string $reason = null,
    ): ResourceAllocationRecommendation {
        if (! in_array($decision, ['approved', 'rejected'], true)) {
            throw new InvalidArgumentException('Decision must be approved or rejected.');
        }

        if ($recommendation->approval_status !== 'pending') {
            throw new InvalidArgumentException('Only pending recommendations can be decided.');
        }

        return DB::transaction(function () use ($approver, $recommendation, $decision, $reason) {
            $recommendation->update([
                'approval_status' => $decision,
                'approved_by' => $approver->id,
                'decided_at' => now(),
                'decision_reason' => $reason,
            ]);

            if ($decision === 'approved' && $recommendation->recommended_department_id) {
                $recommendation->incident()->update([
                    'department_id' => $recommendation->recommended_department_id,
                ]);
            }

            $this->auditLogger->log(
                action: "allocation.{$decision}",
                actor: $approver,
                auditable: $recommendation,
                newValues: [
                    'incident_id' => $recommendation->incident_id,
                    'recommended_department_id' => $recommendation->recommended_department_id,
                    'recommended_officer_id' => $recommendation->recommended_officer_id,
                    'decision_reason' => $reason,
                ],
                municipalityId: $recommendation->municipality_id,
            );

            return $recommendation->fresh();
        });
    }
}
