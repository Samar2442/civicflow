<?php

namespace App\Http\Controllers\Infrastructure;

use App\Http\Controllers\Controller;
use App\Http\Requests\Infrastructure\StoreAssetMaintenanceRequest;
use App\Models\Asset;
use App\Models\AssetMaintenanceHistory;
use App\Services\AssetMaintenanceService;
use App\Services\AssetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AssetMaintenanceController extends Controller
{
    public function __construct(
        private readonly AssetMaintenanceService $maintenanceService,
        private readonly AssetService $assetService,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Asset::class);

        $user = $request->user();
        $scopedAssetIds = $this->assetService->scopeForUser(Asset::query(), $user)->select('id');

        $records = AssetMaintenanceHistory::with(['asset:id,asset_code,name', 'department:id,name', 'contractor:id,name'])
            ->whereIn('asset_id', $scopedAssetIds)
            ->latest('started_at')
            ->paginate(20);

        $canViewFinancial = $user->isSuperAdmin() || $user->hasPermission('asset.view_financial');

        return view('infrastructure.maintenance.index', compact('records', 'canViewFinancial'));
    }

    public function store(StoreAssetMaintenanceRequest $request, Asset $asset): RedirectResponse
    {
        $this->authorize('recordMaintenance', $asset);

        $this->maintenanceService->recordMaintenance(
            actor: $request->user(),
            asset: $asset,
            data: $request->validated(),
            evidence: $request->file('evidence'),
        );

        return redirect()
            ->route('assets.show', $asset)
            ->with('status', 'Maintenance history record added.');
    }
}
