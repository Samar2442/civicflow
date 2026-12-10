<?php

namespace App\Http\Controllers\Infrastructure;

use App\Enums\AssetCondition;
use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\EmergencyAlert;
use App\Models\Incident;
use App\Models\Ward;
use App\Models\WorkOrder;
use App\Services\GisService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GisController extends Controller
{
    public function __construct(
        private readonly GisService $gisService,
    ) {}

    public function map(Request $request): View
    {
        $this->authorize('viewAny', Asset::class);

        $user = $request->user();
        $categories = AssetCategory::where('is_active', true)->orderBy('name')->get();
        $wards = Ward::when($user->municipality_id, fn ($q) => $q->where('municipality_id', $user->municipality_id))
            ->orderBy('name')
            ->get();

        return view('infrastructure.gis.map', [
            'categories' => $categories,
            'wards' => $wards,
            'conditions' => AssetCondition::cases(),
        ]);
    }

    public function assetsData(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Asset::class);

        $filters = $request->validate([
            'category_id' => ['nullable', 'integer'],
            'ward_id' => ['nullable', 'integer'],
            'department_id' => ['nullable', 'integer'],
            'condition' => ['nullable', 'string'],
            'operational_status' => ['nullable', 'string'],
            'search' => ['nullable', 'string', 'max:100'],
            'north' => ['nullable', 'numeric', 'between:-90,90'],
            'south' => ['nullable', 'numeric', 'between:-90,90'],
            'east' => ['nullable', 'numeric', 'between:-180,180'],
            'west' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $assets = $this->gisService->queryAssetsForMap($request->user(), $filters);

        return response()->json([
            'count' => $assets->count(),
            'assets' => $assets,
        ]);
    }

    public function layersData(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Asset::class);

        $user = $request->user();
        $municipalityId = $user->isSuperAdmin() ? $request->integer('municipality_id') ?: null : $user->municipality_id;
        $wardId = $request->integer('ward_id') ?: null;

        $incidents = Incident::query()
            ->when($municipalityId, fn ($q) => $q->where('municipality_id', $municipalityId))
            ->when($wardId, fn ($q) => $q->where('ward_id', $wardId))
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->whereNotIn('status', ['closed', 'rejected'])
            ->latest('created_at')
            ->limit(250)
            ->get(['id', 'reference_code', 'title', 'status', 'priority_level', 'risk_score', 'latitude', 'longitude']);

        $alerts = EmergencyAlert::query()
            ->with('ward:id,name')
            ->when($municipalityId, fn ($q) => $q->where('municipality_id', $municipalityId))
            ->when($wardId, fn ($q) => $q->where('ward_id', $wardId))
            ->whereIn('status', ['active', 'acknowledged'])
            ->latest('published_at')
            ->limit(50)
            ->get(['id', 'reference_code', 'title', 'severity', 'category', 'ward_id']);

        $completedWorkOrders = WorkOrder::query()
            ->with('incident:id,latitude,longitude')
            ->when($municipalityId, fn ($q) => $q->where('municipality_id', $municipalityId))
            ->where('status', 'completed')
            ->latest('actual_completed_at')
            ->limit(100)
            ->get()
            ->filter(fn ($wo) => $wo->incident && $wo->incident->latitude && $wo->incident->longitude)
            ->map(fn ($wo) => [
                'id' => $wo->id,
                'reference_code' => $wo->reference_code,
                'title' => $wo->title,
                'latitude' => $wo->incident->latitude,
                'longitude' => $wo->incident->longitude,
            ])
            ->values();

        return response()->json([
            'incidents' => $incidents,
            'critical_zones' => $incidents->where('priority_level', 'critical')->values(),
            'emergency_alerts' => $alerts,
            'completed_work_orders' => $completedWorkOrders,
        ]);
    }
}
