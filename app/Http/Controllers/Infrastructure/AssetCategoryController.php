<?php

namespace App\Http\Controllers\Infrastructure;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Services\AssetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AssetCategoryController extends Controller
{
    public function __construct(
        private readonly AssetService $assetService,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Asset::class);

        $user = $request->user();
        $categories = AssetCategory::withCount(['assets' => function ($q) use ($user) {
            $this->assetService->scopeForUser($q, $user);
        }])->orderBy('name')->get();

        return view('infrastructure.categories.index', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        if (! $request->user()->isSuperAdmin() && ! $request->user()->hasPermission('category.manage')) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:16', 'unique:asset_categories,code'],
            'marker_color' => ['required', 'string', 'max:16'],
            'default_sla_hours' => ['required', 'integer', 'min:1', 'max:720'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        AssetCategory::create([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']) . '-' . strtolower($validated['code']),
            'code' => strtoupper($validated['code']),
            'marker_color' => $validated['marker_color'],
            'default_sla_hours' => $validated['default_sla_hours'],
            'description' => $validated['description'] ?? null,
            'is_active' => true,
        ]);

        return back()->with('status', 'Asset category created.');
    }
}
