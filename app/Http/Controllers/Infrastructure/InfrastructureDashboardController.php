<?php

namespace App\Http\Controllers\Infrastructure;

use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetInspection;
use App\Models\AssetMaintenanceHistory;
use App\Services\AssetService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class InfrastructureDashboardController extends Controller
{
    public function __construct(
        private readonly AssetService $assetService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $baseQuery = $this->assetService->scopeForUser(Asset::query(), $user);

        $totalAssets = (clone $baseQuery)->count();
        $criticalAssets = (clone $baseQuery)->whereIn('condition', [AssetCondition::POOR->value, AssetCondition::CRITICAL->value])->count();
        $underMaintenance = (clone $baseQuery)->where('operational_status', AssetStatus::UNDER_MAINTENANCE->value)->count();
        $dueInspections = (clone $baseQuery)
            ->whereNotNull('next_inspection_at')
            ->whereDate('next_inspection_at', '<=', now()->addDays(14))
            ->count();

        $byCondition = (clone $baseQuery)
            ->select('condition', DB::raw('COUNT(*) as total'))
            ->groupBy('condition')
            ->pluck('total', 'condition');

        $byCategory = (clone $baseQuery)
            ->join('asset_categories', 'assets.category_id', '=', 'asset_categories.id')
            ->select('asset_categories.name', 'asset_categories.marker_color', DB::raw('COUNT(assets.id) as total'))
            ->groupBy('asset_categories.id', 'asset_categories.name', 'asset_categories.marker_color')
            ->orderByDesc('total')
            ->get();

        $recentAssets = (clone $baseQuery)
            ->with(['category:id,name,marker_color', 'ward:id,name', 'department:id,name'])
            ->latest()
            ->limit(6)
            ->get();

        return view('infrastructure.dashboard', compact(
            'totalAssets',
            'criticalAssets',
            'underMaintenance',
            'dueInspections',
            'byCondition',
            'byCategory',
            'recentAssets',
        ));
    }

    public function reports(Request $request): View
    {
        $user = $request->user();
        $baseQuery = $this->assetService->scopeForUser(Asset::query(), $user);

        $conditionCounts = (clone $baseQuery)
            ->select('condition', DB::raw('COUNT(*) as total'))
            ->groupBy('condition')
            ->pluck('total', 'condition');

        $statusCounts = (clone $baseQuery)
            ->select('operational_status', DB::raw('COUNT(*) as total'))
            ->groupBy('operational_status')
            ->pluck('total', 'operational_status');

        $categorySummary = AssetCategory::withCount(['assets' => function ($q) use ($user) {
            $this->assetService->scopeForUser($q, $user);
        }])->orderBy('name')->get();

        $inspectionsCount = AssetInspection::whereIn('asset_id', (clone $baseQuery)->select('id'))->count();
        $maintenanceCount = AssetMaintenanceHistory::whereIn('asset_id', (clone $baseQuery)->select('id'))->count();

        $canViewFinancial = $user->isSuperAdmin() || $user->hasPermission('asset.view_financial');
        $totalReplacementValue = $canViewFinancial
            ? (clone $baseQuery)->sum('estimated_replacement_cost')
            : null;

        return view('infrastructure.reports', compact(
            'conditionCounts',
            'statusCounts',
            'categorySummary',
            'inspectionsCount',
            'maintenanceCount',
            'canViewFinancial',
            'totalReplacementValue',
        ));
    }
}
