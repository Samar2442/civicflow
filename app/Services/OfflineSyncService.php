<?php

namespace App\Services;

use App\Enums\InspectionStatus;
use App\Models\Inspection;
use App\Models\OfflineSyncOperation;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class OfflineSyncService
{
    public function __construct(
        private readonly InspectionService $inspectionService,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * Process an offline operation idempotently by client_uuid.
     *
     * @throws AuthorizationException
     */
    public function process(User $user, array $operation): OfflineSyncOperation
    {
        $clientUuid = $operation['client_uuid'];

        if ($existing = OfflineSyncOperation::where('client_uuid', $clientUuid)->first()) {
            if ((int) $existing->user_id !== (int) $user->id) {
                throw new AuthorizationException('Offline operation UUID belongs to a different user.');
            }

            return $existing;
        }

        $type = $operation['operation_type'];
        $entityId = (int) $operation['entity_id'];
        $payload = $operation['payload'] ?? [];

        if ($type !== 'inspection_submit') {
            throw new \InvalidArgumentException("Unsupported offline operation type: {$type}");
        }

        $inspection = Inspection::findOrFail($entityId);

        if (! $user->isSuperAdmin() && (int) $inspection->municipality_id !== (int) $user->municipality_id) {
            throw new AuthorizationException('Cross-municipality offline sync is prohibited.');
        }

        if ($inspection->inspector_id && (int) $inspection->inspector_id !== (int) $user->id && ! $user->isSuperAdmin()) {
            throw new AuthorizationException('You are not the assigned inspector for this inspection.');
        }

        // Conflict check: inspection already finalized
        if (in_array($inspection->status, [InspectionStatus::APPROVED, InspectionStatus::REJECTED], true)) {
            return OfflineSyncOperation::create([
                'client_uuid' => $clientUuid,
                'user_id' => $user->id,
                'municipality_id' => $user->municipality_id,
                'operation_type' => $type,
                'entity_type' => Inspection::class,
                'entity_id' => $inspection->id,
                'client_created_at' => $operation['client_created_at'] ?? now(),
                'payload' => $payload,
                'status' => 'conflict',
                'error_message' => "Inspection already finalized ({$inspection->status->value}).",
            ]);
        }

        return DB::transaction(function () use ($user, $clientUuid, $type, $inspection, $payload, $operation): OfflineSyncOperation {
            $this->inspectionService->submitFindings($user, $inspection, $payload);

            $record = OfflineSyncOperation::create([
                'client_uuid' => $clientUuid,
                'user_id' => $user->id,
                'municipality_id' => $user->municipality_id,
                'operation_type' => $type,
                'entity_type' => Inspection::class,
                'entity_id' => $inspection->id,
                'client_created_at' => $operation['client_created_at'] ?? now(),
                'payload' => $payload,
                'status' => 'synced',
                'server_ack_at' => now(),
            ]);

            $this->auditLogger->log(
                action: 'pwa.offline_sync_completed',
                actor: $user,
                auditable: $record,
                newValues: ['client_uuid' => $clientUuid, 'inspection_id' => $inspection->id],
                municipalityId: $user->municipality_id,
            );

            return $record;
        });
    }
}
