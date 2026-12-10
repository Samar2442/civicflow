<?php

namespace App\Services;

use App\Enums\AssetDocumentType;
use App\Models\Asset;
use App\Models\AssetMaintenanceHistory;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class AssetMaintenanceService
{
    public function __construct(
        private readonly AssetDocumentService $documentService,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function recordMaintenance(
        User $actor,
        Asset $asset,
        array $data,
        ?UploadedFile $evidence = null,
    ): AssetMaintenanceHistory {
        return DB::transaction(function () use ($actor, $asset, $data, $evidence): AssetMaintenanceHistory {
            $record = AssetMaintenanceHistory::create([
                'asset_id' => $asset->id,
                'municipality_id' => $asset->municipality_id,
                'department_id' => $data['department_id'] ?? $asset->department_id,
                'contractor_user_id' => $data['contractor_user_id'] ?? null,
                'recorded_by' => $actor->id,
                'maintenance_type' => $data['maintenance_type'],
                'description' => $data['description'],
                'started_at' => $data['started_at'],
                'completed_at' => $data['completed_at'] ?? null,
                'cost' => $data['cost'] ?? null,
            ]);

            if ($evidence) {
                $this->documentService->store(
                    actor: $actor,
                    asset: $asset,
                    file: $evidence,
                    documentType: AssetDocumentType::MAINTENANCE_EVIDENCE,
                    title: 'Maintenance #' . $record->id . ' Evidence',
                    isPublic: false,
                    documentable: $record,
                );
            }

            $this->auditLogger->log(
                action: 'asset.maintenance_recorded',
                actor: $actor,
                auditable: $record,
                newValues: ['maintenance_type' => $record->maintenance_type, 'asset_code' => $asset->asset_code],
                municipalityId: $asset->municipality_id,
            );

            return $record;
        });
    }
}
