<?php

namespace App\Http\Controllers\Infrastructure;

use App\Http\Controllers\Controller;
use App\Http\Requests\Infrastructure\StoreAssetInspectionRequest;
use App\Models\Asset;
use App\Models\AssetInspection;
use App\Services\AssetInspectionService;
use App\Services\AssetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AssetInspectionController extends Controller
{
    public function __construct(
        private readonly AssetInspectionService $inspectionService,
        private readonly AssetService $assetService,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Asset::class);

        $scopedAssetIds = $this->assetService->scopeForUser(Asset::query(), $request->user())->select('id');

        $inspections = AssetInspection::with(['asset:id,asset_code,name', 'inspector:id,name'])
            ->whereIn('asset_id', $scopedAssetIds)
            ->latest('inspected_at')
            ->paginate(20);

        return view('infrastructure.inspections.index', compact('inspections'));
    }

    public function store(StoreAssetInspectionRequest $request, Asset $asset): RedirectResponse
    {
        $this->authorize('inspect', $asset);

        $this->inspectionService->recordInspection(
            inspector: $request->user(),
            asset: $asset,
            data: $request->validated(),
            photo: $request->file('photo'),
        );

        return redirect()
            ->route('assets.show', $asset)
            ->with('status', 'Field inspection recorded.');
    }
}
