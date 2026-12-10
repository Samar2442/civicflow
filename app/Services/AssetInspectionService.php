<?php

namespace App\Services;

use App\Enums\AssetDocumentType;
use App\Models\Asset;
use App\Models\AssetConditionHistory;
use App\Models\AssetInspection;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class AssetInspectionService
{
    public function __construct(
        private readonly AssetDocumentService $documentService,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function recordInspection(
        User $inspector,
        Asset $asset,
        array $data,
        ?UploadedFile $photo = null,
    ): AssetInspection {
        return DB::transaction(function () use ($inspector, $asset, $data, $photo): AssetInspection {
            $inspectedAt = $data['inspected_at'] ?? now();

            $inspection = AssetInspection::create([
                'asset_id' => $asset->id,
                'municipality_id' => $asset->municipality_id,
                'inspector_id' => $inspector->id,
                'inspected_at' => $inspectedAt,
                'condition_rating' => $data['condition_rating'],
                'notes' => $data['notes'],
                'recommended_action' => $data['recommended_action'] ?? null,
                'follow_up_date' => $data['follow_up_date'] ?? null,
            ]);

            $prevCondition = $asset->condition->value;
            $newCondition = $data['condition_rating'];

            $asset->update([
                'condition' => $newCondition,
                'last_inspection_at' => $inspectedAt,
                'next_inspection_at' => $data['follow_up_date'] ?? $asset->next_inspection_at,
            ]);

            if ($prevCondition !== $newCondition) {
                AssetConditionHistory::create([
                    'asset_id' => $asset->id,
                    'changed_by' => $inspector->id,
                    'previous_condition' => $prevCondition,
                    'new_condition' => $newCondition,
                    'previous_status' => $asset->operational_status->value,
                    'new_status' => $asset->operational_status->value,
                    'reason' => 'Updated via field inspection #' . $inspection->id,
                    'recorded_at' => now(),
                ]);
            }

            if ($photo) {
                $this->documentService->store(
                    actor: $inspector,
                    asset: $asset,
                    file: $photo,
                    documentType: AssetDocumentType::INSPECTION_PHOTO,
                    title: 'Inspection #' . $inspection->id . ' Photo',
                    isPublic: false,
                    documentable: $inspection,
                );
            }

            $this->auditLogger->log(
                action: 'asset.inspected',
                actor: $inspector,
                auditable: $inspection,
                newValues: ['condition_rating' => $newCondition, 'asset_code' => $asset->asset_code],
                municipalityId: $asset->municipality_id,
            );

            return $inspection;
        });
    }
}
