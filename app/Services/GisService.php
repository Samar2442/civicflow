<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\User;
use Illuminate\Support\Collection;

class GisService
{
    public function __construct(
        private readonly AssetService $assetService,
    ) {}

    public function queryAssetsForMap(User $user, array $filters): Collection
    {
        $query = Asset::query()
            ->select([
                'assets.id',
                'assets.asset_code',
                'assets.municipality_id',
                'assets.ward_id',
                'assets.department_id',
                'assets.category_id',
                'assets.name',
                'assets.address',
                'assets.latitude',
                'assets.longitude',
                'assets.condition',
                'assets.operational_status',
                'assets.last_inspection_at',
                'assets.next_inspection_at',
                'assets.is_public',
            ])
            ->with([
                'category:id,name,slug,code,icon,marker_color',
                'ward:id,name,code',
                'department:id,name,code',
            ]);

        $this->assetService->scopeForUser($query, $user);

        if (! empty($filters['category_id'])) {
            $query->where('assets.category_id', (int) $filters['category_id']);
        }

        if (! empty($filters['ward_id'])) {
            $query->where('assets.ward_id', (int) $filters['ward_id']);
        }

        if (! empty($filters['department_id'])) {
            $query->where('assets.department_id', (int) $filters['department_id']);
        }

        if (! empty($filters['condition'])) {
            $query->where('assets.condition', $filters['condition']);
        }

        if (! empty($filters['operational_status'])) {
            $query->where('assets.operational_status', $filters['operational_status']);
        }

        if (! empty($filters['search'])) {
            $term = '%' . trim($filters['search']) . '%';
            $query->where(function ($q) use ($term) {
                $q->where('assets.asset_code', 'like', $term)
                    ->orWhere('assets.name', 'like', $term)
                    ->orWhere('assets.address', 'like', $term);
            });
        }

        if (isset($filters['north'], $filters['south'], $filters['east'], $filters['west'])) {
            $query->whereBetween('assets.latitude', [(float) $filters['south'], (float) $filters['north']])
                ->whereBetween('assets.longitude', [(float) $filters['west'], (float) $filters['east']]);
        }

        return $query->limit(1000)->get()->map(function (Asset $asset) {
            return [
                'id' => $asset->id,
                'asset_code' => $asset->asset_code,
                'name' => $asset->name,
                'address' => $asset->address,
                'latitude' => (float) $asset->latitude,
                'longitude' => (float) $asset->longitude,
                'condition' => $asset->condition->value,
                'condition_label' => $asset->condition->label(),
                'condition_color' => $asset->condition->markerColor(),
                'status' => $asset->operational_status->value,
                'status_label' => $asset->operational_status->label(),
                'category' => $asset->category?->name,
                'category_code' => $asset->category?->code,
                'category_color' => $asset->category?->marker_color ?? '#0d6efd',
                'ward' => $asset->ward?->name,
                'department' => $asset->department?->name,
                'last_inspection' => $asset->last_inspection_at?->format('Y-m-d'),
                'next_inspection' => $asset->next_inspection_at?->format('Y-m-d'),
                'url' => route('assets.show', $asset),
            ];
        });
    }

    public function findNearbyAssets(
        User $user,
        float $latitude,
        float $longitude,
        float $radiusMeters = 1000,
        ?int $excludeAssetId = null,
        int $limit = 8,
    ): Collection {
        $query = Asset::query()
            ->select([
                'assets.id',
                'assets.asset_code',
                'assets.name',
                'assets.condition',
                'assets.operational_status',
                'assets.category_id',
                'assets.ward_id',
                'assets.latitude',
                'assets.longitude',
            ])
            ->selectRaw(
                'ST_Distance_Sphere(assets.location, ST_SRID(POINT(?, ?), 4326)) AS distance_meters',
                [$longitude, $latitude]
            )
            ->with(['category:id,name,code,marker_color', 'ward:id,name']);

        $this->assetService->scopeForUser($query, $user);

        if ($excludeAssetId) {
            $query->where('assets.id', '!=', $excludeAssetId);
        }

        return $query
            ->whereRaw('ST_Distance_Sphere(assets.location, ST_SRID(POINT(?, ?), 4326)) <= ?', [$longitude, $latitude, $radiusMeters])
            ->orderBy('distance_meters')
            ->limit($limit)
            ->get();
    }
}
