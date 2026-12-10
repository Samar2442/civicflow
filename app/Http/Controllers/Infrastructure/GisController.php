<?php

namespace App\Http\Controllers\Infrastructure;

use App\Enums\AssetCondition;
use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\Ward;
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
}
