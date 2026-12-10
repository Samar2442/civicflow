<?php

namespace App\Services;

use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use App\Enums\RoleSlug;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetConditionHistory;
use App\Models\Municipality;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class AssetService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function scopeForUser(Builder $query, User $user): Builder
    {
        if ($user->isSuperAdmin()) {
            return $query;
        }

        $query->where('assets.municipality_id', $user->municipality_id);

        if ($user->hasRole(RoleSlug::DEPARTMENT_HEAD) && $user->department_id) {
            $query->where('assets.department_id', $user->department_id);
        }

        if ($user->hasRole(RoleSlug::CONTRACTOR)) {
            $query->whereHas('maintenanceHistories', function (Builder $sub) use ($user) {
                $sub->where('contractor_user_id', $user->id);
            });
        }

        if ($user->hasRole(RoleSlug::CITIZEN)) {
            $query->where('assets.is_public', true);
        }

        return $query;
    }

    public function generatePermanentCode(Municipality $municipality, AssetCategory $category): string
    {
        $prefix = strtoupper($municipality->code . '-' . $category->code);
        $count = Asset::withTrashed()
            ->where('municipality_id', $municipality->id)
            ->where('category_id', $category->id)
            ->count();

        do {
            $count++;
            $candidate = sprintf('%s-%04d', $prefix, $count);
        } while (Asset::withTrashed()->where('asset_code', $candidate)->exists());

        return $candidate;
    }

    public function create(User $actor, array $data): Asset
    {
        return DB::transaction(function () use ($actor, $data): Asset {
            $municipality = Municipality::findOrFail($data['municipality_id']);
            $category = AssetCategory::findOrFail($data['category_id']);

            $assetCode = ! empty($data['asset_code'])
                ? strtoupper(trim($data['asset_code']))
                : $this->generatePermanentCode($municipality, $category);

            $lat = (float) $data['latitude'];
            $lng = (float) $data['longitude'];

            $asset = Asset::create([
                'asset_code' => $assetCode,
                'municipality_id' => $municipality->id,
                'ward_id' => $data['ward_id'],
                'department_id' => $data['department_id'],
                'category_id' => $category->id,
                'created_by' => $actor->id,
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'address' => $data['address'] ?? null,
                'latitude' => $lat,
                'longitude' => $lng,
                'location' => DB::raw(sprintf('ST_SRID(POINT(%.7F, %.7F), 4326)', $lng, $lat)),
                'installation_date' => $data['installation_date'] ?? null,
                'ownership_type' => $data['ownership_type'] ?? 'municipal',
                'owner_name' => $data['owner_name'] ?? null,
                'condition' => $data['condition'] ?? AssetCondition::GOOD->value,
                'operational_status' => $data['operational_status'] ?? AssetStatus::OPERATIONAL->value,
                'estimated_replacement_cost' => $data['estimated_replacement_cost'] ?? null,
                'next_inspection_at' => $data['next_inspection_at'] ?? null,
                'warranty_provider' => $data['warranty_provider'] ?? null,
                'warranty_expires_at' => $data['warranty_expires_at'] ?? null,
                'is_public' => $data['is_public'] ?? true,
            ]);

            AssetConditionHistory::create([
                'asset_id' => $asset->id,
                'changed_by' => $actor->id,
                'previous_condition' => null,
                'new_condition' => $asset->condition->value,
                'previous_status' => null,
                'new_status' => $asset->operational_status->value,
                'reason' => 'Initial asset registration',
                'recorded_at' => now(),
            ]);

            $this->auditLogger->log(
                action: 'asset.created',
                actor: $actor,
                auditable: $asset,
                newValues: ['asset_code' => $asset->asset_code, 'name' => $asset->name],
                municipalityId: $asset->municipality_id,
            );

            return $asset->refresh();
        });
    }

    public function update(User $actor, Asset $asset, array $data): Asset
    {
        return DB::transaction(function () use ($actor, $asset, $data): Asset {
            $prevCondition = $asset->condition->value;
            $prevStatus = $asset->operational_status->value;

            $lat = isset($data['latitude']) ? (float) $data['latitude'] : (float) $asset->latitude;
            $lng = isset($data['longitude']) ? (float) $data['longitude'] : (float) $asset->longitude;

            // Permanent asset_code is intentionally excluded from updates.
            $payload = [
                'ward_id' => $data['ward_id'] ?? $asset->ward_id,
                'department_id' => $data['department_id'] ?? $asset->department_id,
                'category_id' => $data['category_id'] ?? $asset->category_id,
                'name' => $data['name'] ?? $asset->name,
                'description' => $data['description'] ?? $asset->description,
                'address' => $data['address'] ?? $asset->address,
                'latitude' => $lat,
                'longitude' => $lng,
                'location' => DB::raw(sprintf('ST_SRID(POINT(%.7F, %.7F), 4326)', $lng, $lat)),
                'installation_date' => $data['installation_date'] ?? $asset->installation_date,
                'ownership_type' => $data['ownership_type'] ?? $asset->ownership_type,
                'owner_name' => $data['owner_name'] ?? $asset->owner_name,
                'condition' => $data['condition'] ?? $prevCondition,
                'operational_status' => $data['operational_status'] ?? $prevStatus,
                'estimated_replacement_cost' => array_key_exists('estimated_replacement_cost', $data)
                    ? $data['estimated_replacement_cost']
                    : $asset->estimated_replacement_cost,
                'next_inspection_at' => $data['next_inspection_at'] ?? $asset->next_inspection_at,
                'warranty_provider' => $data['warranty_provider'] ?? $asset->warranty_provider,
                'warranty_expires_at' => $data['warranty_expires_at'] ?? $asset->warranty_expires_at,
                'is_public' => array_key_exists('is_public', $data) ? (bool) $data['is_public'] : $asset->is_public,
            ];

            $asset->update($payload);
            $asset->refresh();

            if ($prevCondition !== $asset->condition->value || $prevStatus !== $asset->operational_status->value) {
                AssetConditionHistory::create([
                    'asset_id' => $asset->id,
                    'changed_by' => $actor->id,
                    'previous_condition' => $prevCondition,
                    'new_condition' => $asset->condition->value,
                    'previous_status' => $prevStatus,
                    'new_status' => $asset->operational_status->value,
                    'reason' => $data['status_reason'] ?? 'Asset record updated',
                    'recorded_at' => now(),
                ]);
            }

            $this->auditLogger->log(
                action: 'asset.updated',
                actor: $actor,
                auditable: $asset,
                oldValues: ['condition' => $prevCondition, 'operational_status' => $prevStatus],
                newValues: ['condition' => $asset->condition->value, 'operational_status' => $asset->operational_status->value],
                municipalityId: $asset->municipality_id,
            );

            return $asset;
        });
    }

    public function archive(User $actor, Asset $asset, ?string $reason = null): void
    {
        DB::transaction(function () use ($actor, $asset, $reason): void {
            $prevCondition = $asset->condition->value;
            $prevStatus = $asset->operational_status->value;

            $asset->update([
                'operational_status' => AssetStatus::RETIRED->value,
            ]);

            AssetConditionHistory::create([
                'asset_id' => $asset->id,
                'changed_by' => $actor->id,
                'previous_condition' => $prevCondition,
                'new_condition' => $prevCondition,
                'previous_status' => $prevStatus,
                'new_status' => AssetStatus::RETIRED->value,
                'reason' => $reason ?? 'Asset archived',
                'recorded_at' => now(),
            ]);

            $asset->delete();

            $this->auditLogger->log(
                action: 'asset.archived',
                actor: $actor,
                auditable: $asset,
                metadata: ['reason' => $reason],
                municipalityId: $asset->municipality_id,
            );
        });
    }
}
