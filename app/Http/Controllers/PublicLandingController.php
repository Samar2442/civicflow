<?php

namespace App\Http\Controllers;

use App\Services\MetropolitanLandingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicLandingController extends Controller
{
    public function __construct(
        private readonly MetropolitanLandingService $landingService,
    ) {}

    public function index(Request $request): View
    {
        $overview = $this->landingService->getOverview();
        $categories = $this->landingService->getCategoryBreakdown();
        $municipalities = $this->landingService->getMunicipalDirectory($request->only(['search', 'district', 'local_body_type', 'risk']));
        $districts = $this->landingService->getDistrictOptions();
        $alerts = $this->landingService->getPublicAlerts();
        $analytics = $this->landingService->getAnalyticsPayload($request->string('range', '90d')->toString());

        return view('welcome', compact('overview', 'categories', 'municipalities', 'districts', 'alerts', 'analytics'));
    }

    public function overview(): JsonResponse
    {
        return response()->json($this->landingService->getOverview());
    }

    public function municipalities(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:80'],
            'local_body_type' => ['nullable', 'string', 'max:60'],
            'risk' => ['nullable', 'in:high_incidents'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        return response()->json($this->landingService->getMunicipalDirectory($validated));
    }

    public function infrastructure(): JsonResponse
    {
        return response()->json([
            'categories' => $this->landingService->getCategoryBreakdown(),
        ]);
    }

    public function incidentStatistics(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'range' => ['nullable', 'in:7d,30d,90d,year'],
        ]);

        $analytics = $this->landingService->getAnalyticsPayload($validated['range'] ?? '90d');

        return response()->json([
            'range' => $analytics['range'],
            'trend' => $analytics['trend'],
            'department_performance' => $analytics['department_performance'],
        ]);
    }

    public function riskDistribution(): JsonResponse
    {
        $analytics = $this->landingService->getAnalyticsPayload('90d');

        return response()->json([
            'risk_distribution' => $analytics['risk_distribution'],
        ]);
    }

    public function emergencyAlerts(): JsonResponse
    {
        return response()->json([
            'alerts' => $this->landingService->getPublicAlerts(),
        ]);
    }

    public function analytics(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'range' => ['nullable', 'in:7d,30d,90d,year'],
        ]);

        return response()->json(
            $this->landingService->getAnalyticsPayload($validated['range'] ?? '90d')
        );
    }

    public function gisExplorer(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category_id' => ['nullable', 'integer'],
            'severity' => ['nullable', 'in:low,moderate,high,very_high,critical'],
            'district' => ['nullable', 'string', 'max:80'],
        ]);

        return response()->json($this->landingService->getPublicGisPayload($validated));
    }
}
