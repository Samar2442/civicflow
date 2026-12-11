<?php

namespace App\Services;

use App\Enums\RoleSlug;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\Budget;
use App\Models\CommunityVerification;
use App\Models\Contractor;
use App\Models\Department;
use App\Models\EmergencyAlert;
use App\Models\Expenditure;
use App\Models\Incident;
use App\Models\Municipality;
use App\Models\SlaTracking;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class MetropolitanLandingService
{
    public function getOverview(): array
    {
        return Cache::remember('landing.metropolitan.overview', 120, function (): array {
            $ulbsCovered = Municipality::where('is_active', true)->count();
            $verifiedUlbs = Municipality::where('is_active', true)->where('verification_status', 'official_verified')->count();
            $syntheticUlbs = Municipality::where('is_active', true)->where('verification_status', 'synthetic_demo')->count();

            $citizens = User::whereHas('roles', fn ($q) => $q->where('slug', RoleSlug::CITIZEN->value))->count();

            $totalAssets = Asset::count();
            $healthyAssets = Asset::whereIn('condition', ['excellent', 'good'])->count();

            $totalIncidents = Incident::count();
            $resolvedIncidents = Incident::whereIn('status', ['resolved', 'closed', 'awaiting_citizen_verification'])->count();

            $activeAlerts = EmergencyAlert::whereIn('status', ['active', 'acknowledged'])->count();

            $totalSla = SlaTracking::count();
            $breachedSla = SlaTracking::where('status', 'breached')->count();

            $hasDemoData = Municipality::whereIn('dataset_type', ['kma_demo', 'synthetic_placeholder'])->exists();

            return [
                'ulbs_covered' => $ulbsCovered,
                'verified_ulbs' => $verifiedUlbs,
                'synthetic_ulbs' => $syntheticUlbs,
                'registered_citizens' => $citizens,
                'infrastructure_assets' => $totalAssets,
                'reported_incidents' => $totalIncidents,
                'resolved_incidents' => $resolvedIncidents,
                'resolution_rate' => $totalIncidents > 0 ? round(($resolvedIncidents / $totalIncidents) * 100, 1) : 0.0,
                'active_emergency_alerts' => $activeAlerts,
                'sla_compliance_rate' => $totalSla > 0 ? round((($totalSla - $breachedSla) / $totalSla) * 100, 1) : 100.0,
                'infrastructure_health_index' => $totalAssets > 0 ? round(($healthyAssets / $totalAssets) * 100, 1) : 0.0,
                'has_demo_data' => $hasDemoData,
            ];
        });
    }

    public function getCategoryBreakdown(): Collection
    {
        return AssetCategory::query()
            ->where('is_active', true)
            ->withCount(['assets'])
            ->orderByDesc('assets_count')
            ->get(['id', 'name', 'slug', 'icon', 'description']);
    }

    public function getMunicipalDirectory(array $filters = []): LengthAwarePaginator
    {
        $search = trim((string) ($filters['search'] ?? ''));
        $district = trim((string) ($filters['district'] ?? ''));
        $type = trim((string) ($filters['local_body_type'] ?? ''));
        $riskFilter = trim((string) ($filters['risk'] ?? ''));

        return Municipality::query()
            ->where('is_active', true)
            ->withCount([
                'assets',
                'incidents as active_incidents_count' => fn ($q) => $q->whereNotIn('status', ['resolved', 'closed', 'rejected']),
                'incidents as resolved_incidents_count' => fn ($q) => $q->whereIn('status', ['resolved', 'closed', 'awaiting_citizen_verification']),
                'assets as healthy_assets_count' => fn ($q) => $q->whereIn('condition', ['excellent', 'good']),
            ])
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search) {
                $sub->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('district', 'like', "%{$search}%");
            }))
            ->when($district !== '', fn ($q) => $q->where('district', $district))
            ->when($type !== '', fn ($q) => $q->where('local_body_type', $type))
            ->when($riskFilter === 'high_incidents', fn ($q) => $q->having('active_incidents_count', '>=', 5))
            ->orderByRaw("CASE WHEN verification_status = 'official_verified' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->paginate((int) ($filters['per_page'] ?? 12))
            ->withQueryString();
    }

    public function getPublicGisPayload(array $filters = []): array
    {
        $categoryId = $filters['category_id'] ?? null;
        $severity = $filters['severity'] ?? null;
        $district = $filters['district'] ?? null;

        $municipalities = Municipality::query()
            ->where('is_active', true)
            ->whereNotNull('center_latitude')
            ->whereNotNull('center_longitude')
            ->when($district, fn ($q) => $q->where('district', $district))
            ->withCount(['assets', 'incidents'])
            ->get([
                'id', 'name', 'code', 'district', 'local_body_type', 'verified_ward_count',
                'center_latitude', 'center_longitude', 'verification_status', 'dataset_type',
            ]);

        $assets = Asset::query()
            ->with(['category:id,name', 'municipality:id,name,district'])
            ->where('is_public', true)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
            ->when($district, fn ($q) => $q->whereHas('municipality', fn ($mq) => $mq->where('district', $district)))
            ->latest('id')
            ->limit(350)
            ->get(['id', 'asset_code', 'name', 'category_id', 'municipality_id', 'condition', 'operational_status', 'latitude', 'longitude']);

        $incidents = Incident::query()
            ->with(['category:id,name', 'municipality:id,name,district'])
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->whereNotIn('status', ['draft', 'rejected'])
            ->when($severity, fn ($q) => $q->where('priority_level', $severity))
            ->when($district, fn ($q) => $q->whereHas('municipality', fn ($mq) => $mq->where('district', $district)))
            ->latest('created_at')
            ->limit(350)
            ->get(['id', 'reference_code', 'title', 'status', 'priority_level', 'risk_score', 'category_id', 'municipality_id', 'latitude', 'longitude']);

        $alerts = EmergencyAlert::query()
            ->with(['municipality:id,name,district,center_latitude,center_longitude', 'ward:id,name'])
            ->whereIn('status', ['active', 'acknowledged'])
            ->latest('published_at')
            ->limit(25)
            ->get(['id', 'reference_code', 'municipality_id', 'ward_id', 'category', 'severity', 'title', 'instructions', 'status', 'published_at']);

        return [
            'municipalities' => $municipalities,
            'assets' => $assets,
            'incidents' => $incidents,
            'alerts' => $alerts,
        ];
    }

    public function getAnalyticsPayload(string $range = '90d'): array
    {
        $days = match ($range) {
            '7d' => 7,
            '30d' => 30,
            'year' => 365,
            default => 90,
        };
        $cutoff = now()->subDays($days);

        $trendRows = Incident::query()
            ->where('created_at', '>=', $cutoff)
            ->select(
                DB::raw('DATE(created_at) as day'),
                DB::raw('COUNT(*) as reported'),
                DB::raw("SUM(CASE WHEN status IN ('resolved', 'closed', 'awaiting_citizen_verification') THEN 1 ELSE 0 END) as resolved")
            )
            ->groupBy('day')
            ->orderBy('day')
            ->get();

        $riskDist = Incident::query()
            ->where('created_at', '>=', $cutoff)
            ->select('priority_level', DB::raw('COUNT(*) as total'))
            ->groupBy('priority_level')
            ->pluck('total', 'priority_level');

        $deptPerf = Department::query()
            ->withCount([
                'incidents as total_incidents',
                'incidents as resolved_incidents' => fn ($q) => $q->whereIn('status', ['resolved', 'closed', 'awaiting_citizen_verification']),
            ])
            ->orderByDesc('total_incidents')
            ->limit(6)
            ->get(['id', 'name', 'code']);

        $approvedBudgetCents = (int) Budget::where('status', 'approved')->sum('approved_amount_cents');
        $spentCents = (int) Expenditure::whereIn('payment_status', ['approved', 'scheduled', 'paid'])->sum('amount_cents');

        return [
            'range' => $range,
            'trend' => $trendRows,
            'risk_distribution' => [
                'critical' => (int) ($riskDist['critical'] ?? 0),
                'very_high' => (int) ($riskDist['very_high'] ?? 0),
                'high' => (int) ($riskDist['high'] ?? 0),
                'moderate' => (int) ($riskDist['moderate'] ?? 0),
                'low' => (int) ($riskDist['low'] ?? 0),
            ],
            'department_performance' => $deptPerf,
            'budget_utilization' => [
                'approved_cents' => $approvedBudgetCents,
                'spent_cents' => $spentCents,
                'utilization_pct' => $approvedBudgetCents > 0 ? round(($spentCents / $approvedBudgetCents) * 100, 1) : 0.0,
            ],
            'contractor_count' => Contractor::count(),
            'community_verifications' => CommunityVerification::count(),
        ];
    }

    public function getPublicAlerts(): Collection
    {
        return EmergencyAlert::query()
            ->with(['municipality:id,name,district', 'ward:id,name'])
            ->whereIn('status', ['active', 'acknowledged'])
            ->latest('published_at')
            ->limit(8)
            ->get(['id', 'reference_code', 'municipality_id', 'ward_id', 'category', 'severity', 'title', 'instructions', 'status', 'published_at']);
    }

    public function getDistrictOptions(): Collection
    {
        return Municipality::query()
            ->where('is_active', true)
            ->whereNotNull('district')
            ->distinct()
            ->orderBy('district')
            ->pluck('district');
    }
}
