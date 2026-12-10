<?php

namespace App\Services;

use App\Enums\IncidentStatus;
use App\Models\CommunityVerification;
use App\Models\Incident;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CommunityVerificationService
{
    public function __construct(
        private readonly IncidentLifecycleService $lifecycleService,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function submit(User $citizen, Incident $incident, array $data, ?string $ipAddress = null): CommunityVerification
    {
        if (! in_array($incident->status, [IncidentStatus::RESOLVED, IncidentStatus::AWAITING_CITIZEN_VERIFICATION], true)) {
            throw new \DomainException('Incident is not currently eligible for community verification.');
        }

        if (! $citizen->isSuperAdmin() && (int) $citizen->municipality_id !== (int) $incident->municipality_id) {
            throw new \DomainException('Citizens can only verify incidents in their own municipality.');
        }

        if (CommunityVerification::where('incident_id', $incident->id)->where('citizen_id', $citizen->id)->exists()) {
            throw new \DomainException('You have already submitted a community verification for this incident.');
        }

        return DB::transaction(function () use ($citizen, $incident, $data, $ipAddress): CommunityVerification {
            $verification = CommunityVerification::create([
                'incident_id' => $incident->id,
                'municipality_id' => $incident->municipality_id,
                'citizen_id' => $citizen->id,
                'verification_status' => $data['verification_status'],
                'notes' => $data['notes'] ?? null,
                'ip_address' => $ipAddress,
                'submitted_at' => now(),
            ]);

            $persistsCount = CommunityVerification::where('incident_id', $incident->id)
                ->whereIn('verification_status', ['issue_persists', 'poor_quality'])
                ->count();

            // Conflicting feedback triggers reopening for further inspection; public voting NEVER auto-closes critical incidents.
            if ($persistsCount >= 2 && $incident->status->canTransitionTo(IncidentStatus::REOPENED)) {
                $this->lifecycleService->transition(
                    actor: $citizen,
                    incident: $incident,
                    newStatus: IncidentStatus::REOPENED,
                    reason: 'Conflicting community verification feedback triggered reinspection',
                );
            }

            $this->auditLogger->log(
                action: 'incident.community_verified',
                actor: $citizen,
                auditable: $verification,
                newValues: ['status' => $verification->verification_status],
                municipalityId: $incident->municipality_id,
            );

            return $verification;
        });
    }

    public function summaryForIncident(Incident $incident): array
    {
        $rows = CommunityVerification::where('incident_id', $incident->id)
            ->selectRaw('verification_status, COUNT(*) as total')
            ->groupBy('verification_status')
            ->pluck('total', 'verification_status');

        return [
            'repair_complete' => (int) ($rows['repair_complete'] ?? 0),
            'issue_persists' => (int) ($rows['issue_persists'] ?? 0),
            'poor_quality' => (int) ($rows['poor_quality'] ?? 0),
            'total' => (int) $rows->sum(),
        ];
    }
}
