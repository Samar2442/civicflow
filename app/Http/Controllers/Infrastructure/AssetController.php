<?php

namespace App\Http\Controllers\Infrastructure;

use App\Enums\AssetCondition;
use App\Enums\AssetDocumentType;
use App\Enums\AssetStatus;
use App\Enums\RoleSlug;
use App\Http\Controllers\Controller;
use App\Http\Requests\Infrastructure\StoreAssetRequest;
use App\Http\Requests\Infrastructure\UpdateAssetRequest;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\Department;
use App\Models\Municipality;
use App\Models\User;
use App\Models\Ward;
use App\Services\AssetService;
use App\Services\GisService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AssetController extends Controller
{
    public function __construct(
        private readonly AssetService $assetService,
        private readonly GisService $gisService,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Asset::class);

        $user = $request->user();
        $query = Asset::query()
            ->with(['category:id,name,code,marker_color', 'ward:id,name,code', 'department:id,name', 'municipality:id,name']);

        $this->assetService->scopeForUser($query, $user);

        if ($request->filled('search')) {
            $term = '%' . trim($request->string('search')->toString()) . '%';
            $query->where(function ($q) use ($term) {
                $q->where('asset_code', 'like', $term)
                    ->orWhere('name', 'like', $term)
                    ->orWhere('address', 'like', $term);
            });
        }

        foreach (['category_id', 'ward_id', 'department_id', 'condition', 'operational_status'] as $filter) {
            if ($request->filled($filter)) {
                $query->where($filter, $request->input($filter));
            }
        }

        $assets = $query->latest()->paginate(15)->withQueryString();

        $municipalityId = $user->municipality_id;
        $categories = AssetCategory::where('is_active', true)->orderBy('name')->get();
        $wards = Ward::when($municipalityId, fn ($q) => $q->where('municipality_id', $municipalityId))->orderBy('name')->get();
        $departments = Department::when($municipalityId, fn ($q) => $q->where('municipality_id', $municipalityId))->orderBy('name')->get();

        return view('infrastructure.assets.index', compact('assets', 'categories', 'wards', 'departments'));
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Asset::class);

        $user = $request->user();
        $municipalities = $user->isSuperAdmin()
            ? Municipality::where('is_active', true)->orderBy('name')->get()
            : Municipality::where('id', $user->municipality_id)->get();

        $municipalityId = $user->isSuperAdmin() ? $municipalities->first()?->id : $user->municipality_id;
        $wards = Ward::when($municipalityId, fn ($q) => $q->where('municipality_id', $municipalityId))->orderBy('name')->get();
        $departments = Department::when($municipalityId, fn ($q) => $q->where('municipality_id', $municipalityId))->orderBy('name')->get();
        $categories = AssetCategory::where('is_active', true)->orderBy('name')->get();

        return view('infrastructure.assets.create', [
            'municipalities' => $municipalities,
            'wards' => $wards,
            'departments' => $departments,
            'categories' => $categories,
            'conditions' => AssetCondition::cases(),
            'statuses' => AssetStatus::cases(),
        ]);
    }

    public function store(StoreAssetRequest $request): RedirectResponse
    {
        $this->authorize('create', Asset::class);

        $asset = $this->assetService->create($request->user(), $request->validated());

        return redirect()
            ->route('assets.show', $asset)
            ->with('status', "Asset {$asset->asset_code} registered successfully.");
    }

    public function show(Request $request, Asset $asset): View
    {
        $this->authorize('view', $asset);

        $user = $request->user();
        $asset->load([
            'municipality',
            'ward',
            'department',
            'category',
            'creator:id,name',
            'conditionHistories.changedBy:id,name',
            'inspections.inspector:id,name',
            'maintenanceHistories.department:id,name',
            'maintenanceHistories.contractor:id,name',
            'documents.uploader:id,name',
        ]);

        $canViewFinancial = $user->can('viewFinancial', $asset);
        $visibleDocuments = $user->hasRole(RoleSlug::CITIZEN)
            ? $asset->documents->where('is_public', true)
            : $asset->documents;

        $nearbyAssets = $this->gisService->findNearbyAssets(
            user: $user,
            latitude: (float) $asset->latitude,
            longitude: (float) $asset->longitude,
            radiusMeters: 2000,
            excludeAssetId: $asset->id,
        );

        $contractors = User::where('municipality_id', $asset->municipality_id)
            ->whereHas('roles', fn ($q) => $q->where('slug', RoleSlug::CONTRACTOR->value))
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('infrastructure.assets.show', [
            'asset' => $asset,
            'canViewFinancial' => $canViewFinancial,
            'visibleDocuments' => $visibleDocuments,
            'nearbyAssets' => $nearbyAssets,
            'conditions' => AssetCondition::cases(),
            'documentTypes' => AssetDocumentType::cases(),
            'contractors' => $contractors,
            'departments' => Department::where('municipality_id', $asset->municipality_id)->orderBy('name')->get(),
        ]);
    }

    public function edit(Asset $asset): View
    {
        $this->authorize('update', $asset);

        return view('infrastructure.assets.edit', [
            'asset' => $asset,
            'wards' => Ward::where('municipality_id', $asset->municipality_id)->orderBy('name')->get(),
            'departments' => Department::where('municipality_id', $asset->municipality_id)->orderBy('name')->get(),
            'categories' => AssetCategory::where('is_active', true)->orderBy('name')->get(),
            'conditions' => AssetCondition::cases(),
            'statuses' => AssetStatus::cases(),
        ]);
    }

    public function update(UpdateAssetRequest $request, Asset $asset): RedirectResponse
    {
        $this->authorize('update', $asset);

        $this->assetService->update($request->user(), $asset, $request->validated());

        return redirect()
            ->route('assets.show', $asset)
            ->with('status', "Asset {$asset->asset_code} updated.");
    }

    public function archive(Request $request, Asset $asset): RedirectResponse
    {
        $this->authorize('archive', $asset);

        $request->validate(['reason' => ['nullable', 'string', 'max:255']]);

        $this->assetService->archive($request->user(), $asset, $request->input('reason'));

        return redirect()
            ->route('assets.index')
            ->with('status', "Asset {$asset->asset_code} archived.");
    }
}
