<?php

namespace App\Http\Controllers;

use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use App\Enums\ContractorVerificationStatus;
use App\Enums\IncidentStatus;
use App\Enums\PriorityLevel;
use App\Enums\RoleSlug;
use App\Enums\WorkOrderStatus;
use App\Http\Requests\Admin\AssignUserRoleRequest;
use App\Models\Asset;
use App\Models\AuditLog;
use App\Models\Budget;
use App\Models\Contractor;
use App\Models\ContractorPerformance;
use App\Models\Department;
use App\Models\Expenditure;
use App\Models\Incident;
use App\Models\IncidentFeedback;
use App\Models\Inspection;
use App\Models\Municipality;
use App\Models\Role;
use App\Models\SlaEscalation;
use App\Models\SlaTracking;
use App\Models\User;
use App\Models\Ward;
use App\Models\WorkOrder;
use App\Services\UserRoleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly UserRoleService $userRoleService,
    ) {}

    public function index(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $role = $user->primaryRoleSlug();

        if (! $role) {
            abort(403, 'No role assigned to this account.');
        }

        return redirect()->route($role->dashboardRoute());
    }

    public function superAdmin(Request $request): View
    {
        $selectedMunId = $request->filled('municipality_id') ? $request->integer('municipality_id') : null;
        $intel = $this->buildIntelligencePayload($selectedMunId);

        return view('dashboards.super-admin', array_merge($intel, [
            'municipalitiesCount' => Municipality::count(),
            'municipalities' => Municipality::orderBy('name')->get(['id', 'name']),
            'selectedMunicipalityId' => $selectedMunId,
            'recentLogs' => AuditLog::with(['user', 'municipality'])->latest('created_at')->limit(8)->get(),
        ]));
    }

    public function municipalAdmin(Request $request): View
    {
        $municipalityId = $request->user()->municipality_id;
        $municipality = Municipality::findOrFail($municipalityId);
        $intel = $this->buildIntelligencePayload($municipalityId);

        return view('dashboards.municipal-admin', array_merge($intel, [
            'municipality' => $municipality,
            'wardsCount' => Ward::where('municipality_id', $municipalityId)->count(),
            'departmentsCount' => Department::where('municipality_id', $municipalityId)->count(),
            'users' => User::with('roles')->where('municipality_id', $municipalityId)->orderBy('name')->get(),
            'roles' => Role::where('slug', '!=', RoleSlug::SUPER_ADMIN->value)->orderBy('name')->get(),
        ]));
    }

    public function departmentHead(Request $request): View
    {
        $user = $request->user();
        $department = Department::with('municipality')->find($user->department_id);
        $deptId = $user->department_id;
        $munId = $user->municipality_id;

        $incidents = Incident::where('municipality_id', $munId)
            ->when($deptId, fn ($q) => $q->where('department_id', $deptId))
            ->latest()
            ->limit(8)
            ->get();

        $deptAssets = Asset::where('municipality_id', $munId)->when($deptId, fn ($q) => $q->where('department_id', $deptId))->get(['condition']);
        $healthIndex = $this->computeHealthIndex($deptAssets);

        return view('dashboards.department-head', [
            'department' => $department,
            'healthIndex' => $healthIndex,
            'assetsCount' => $deptAssets->count(),
            'incidentsCount' => Incident::where('municipality_id', $munId)->when($deptId, fn ($q) => $q->where('department_id', $deptId))->count(),
            'pendingInspectionsCount' => Inspection::where('municipality_id', $munId)->when($deptId, fn ($q) => $q->where('department_id', $deptId))->whereIn('status', ['scheduled', 'assigned', 'awaiting_review'])->count(),
            'activeWorkOrdersCount' => WorkOrder::where('municipality_id', $munId)->when($deptId, fn ($q) => $q->where('department_id', $deptId))->whereNotIn('status', ['completed', 'cancelled'])->count(),
            'departmentBudgetRemaining' => Budget::where('municipality_id', $munId)->when($deptId, fn ($q) => $q->where('department_id', $deptId))->get()->sum(fn (Budget $b) => $b->remainingBalanceCents()),
            'recentIncidents' => $incidents,
        ]);
    }

    public function fieldOfficer(Request $request): View
    {
        $user = $request->user()->load(['municipality', 'department']);
        $munId = $user->municipality_id;

        $assignedInspections = Inspection::with(['incident:id,reference_code,title', 'ward:id,name'])
            ->where('municipality_id', $munId)
            ->where('inspector_id', $user->id)
            ->latest()
            ->limit(8)
            ->get();

        return view('dashboards.field-officer', [
            'user' => $user,
            'assignedInspectionsCount' => Inspection::where('municipality_id', $munId)->where('inspector_id', $user->id)->whereNotIn('status', ['approved', 'rejected'])->count(),
            'pendingVerificationsCount' => WorkOrder::where('municipality_id', $munId)->whereIn('status', [WorkOrderStatus::WORK_SUBMITTED->value, WorkOrderStatus::UNDER_VERIFICATION->value])->count(),
            'assetsCount' => Asset::where('municipality_id', $munId)->count(),
            'assignedInspections' => $assignedInspections,
        ]);
    }

    public function contractor(Request $request): View
    {
        $user = $request->user()->load('municipality');
        $contractor = Contractor::with('performance')->where('user_id', $user->id)->first();

        $workOrders = $contractor
            ? WorkOrder::with(['incident:id,reference_code', 'department:id,name'])->where('contractor_id', $contractor->id)->latest()->limit(10)->get()
            : collect();

        return view('dashboards.contractor', [
            'user' => $user,
            'contractor' => $contractor,
            'assignedCount' => $contractor ? WorkOrder::where('contractor_id', $contractor->id)->whereNotIn('status', ['completed', 'cancelled'])->count() : 0,
            'completedCount' => $contractor ? WorkOrder::where('contractor_id', $contractor->id)->where('status', 'completed')->count() : 0,
            'performanceScore' => $contractor?->performance?->overall_score,
            'workOrders' => $workOrders,
        ]);
    }

    public function citizen(Request $request): View
    {
        $user = $request->user()->load('municipality');
        $base = Incident::where('reporter_id', $user->id);

        return view('dashboards.citizen', [
            'user' => $user,
            'totalReports' => (clone $base)->count(),
            'pendingReports' => (clone $base)->whereIn('status', [IncidentStatus::SUBMITTED->value, IncidentStatus::UNDER_VALIDATION->value, IncidentStatus::DUPLICATE_REVIEW->value])->count(),
            'inProgressReports' => (clone $base)->whereIn('status', [IncidentStatus::ACCEPTED->value, IncidentStatus::ASSIGNED->value, IncidentStatus::INSPECTION_PENDING->value, IncidentStatus::WORK_ORDER_PENDING->value, IncidentStatus::IN_PROGRESS->value])->count(),
            'resolvedReports' => (clone $base)->whereIn('status', [IncidentStatus::RESOLVED->value, IncidentStatus::AWAITING_CITIZEN_VERIFICATION->value, IncidentStatus::CLOSED->value])->count(),
            'recentReports' => (clone $base)->with(['category:id,name', 'ward:id,name'])->latest()->limit(8)->get(),
        ]);
    }

    public function auditor(Request $request): View
    {
        $user = $request->user();
        $munId = $user->municipality_id;

        $query = AuditLog::with(['user', 'municipality'])->latest('created_at');
        if (! $user->isSuperAdmin()) {
            $query->where('municipality_id', $munId);
        }

        return view('dashboards.auditor', [
            'auditLogs' => $query->paginate(15),
            'budgetsCount' => Budget::when(! $user->isSuperAdmin(), fn ($q) => $q->where('municipality_id', $munId))->count(),
            'expendituresTotalCents' => Expenditure::when(! $user->isSuperAdmin(), fn ($q) => $q->where('municipality_id', $munId))->where('payment_status', 'paid')->sum('amount_cents'),
            'escalationsCount' => SlaEscalation::when(! $user->isSuperAdmin(), fn ($q) => $q->where('municipality_id', $munId))->count(),
        ]);
    }

    public function showMunicipality(Municipality $municipality): View
    {
        $this->authorize('view', $municipality);

        return view('governance.municipality', [
            'municipality' => $municipality->load(['wards', 'departments']),
        ]);
    }

    public function assignRole(AssignUserRoleRequest $request, User $target): RedirectResponse
    {
        $this->authorize('manageRoles', $target);

        $role = Role::findOrFail($request->integer('role_id'));

        $this->userRoleService->assignRole(
            actor: $request->user(),
            target: $target,
            role: $role,
            municipalityId: $request->filled('municipality_id') ? $request->integer('municipality_id') : null,
        );

        return back()->with('status', "Role '{$role->name}' assigned to {$target->name}.");
    }

    private function computeHealthIndex($assets): float
    {
        if ($assets->isEmpty()) {
            return 0.0;
        }

        $weights = [
            AssetCondition::EXCELLENT->value => 100,
            AssetCondition::GOOD->value => 85,
            AssetCondition::FAIR->value => 65,
            AssetCondition::POOR->value => 35,
            AssetCondition::CRITICAL->value => 15,
        ];

        $total = $assets->sum(fn ($a) => $weights[$a->condition->value ?? (string) $a->condition] ?? 70);

        return round($total / $assets->count(), 1);
    }

    private function buildIntelligencePayload(?int $municipalityId): array
    {
        $assetQ = Asset::query()->when($municipalityId, fn ($q) => $q->where('assets.municipality_id', $municipalityId));
        $incQ = Incident::query()->when($municipalityId, fn ($q) => $q->where('incidents.municipality_id', $municipalityId));
        $woQ = WorkOrder::query()->when($municipalityId, fn ($q) => $q->where('municipality_id', $municipalityId));
        $slaQ = SlaTracking::query()->when($municipalityId, fn ($q) => $q->where('municipality_id', $municipalityId));
        $budgetQ = Budget::query()->when($municipalityId, fn ($q) => $q->where('municipality_id', $municipalityId));

        $assets = (clone $assetQ)->get(['id', 'condition', 'operational_status']);
        $healthIndex = $this->computeHealthIndex($assets);

        $totalIncidents = (clone $incQ)->count();
        $resolvedIncidents = (clone $incQ)->whereIn('status', [IncidentStatus::RESOLVED->value, IncidentStatus::CLOSED->value])->count();
        $activeIncidents = $totalIncidents - $resolvedIncidents;
        $criticalIncidents = (clone $incQ)->where('priority_level', PriorityLevel::CRITICAL->value)->count();

        $totalSla = (clone $slaQ)->count();
        $breachedSla = (clone $slaQ)->where('status', 'breached')->count();
        $approachingSla = (clone $slaQ)->where('status', 'approaching')->count();
        $slaCompliance = $totalSla > 0 ? round((($totalSla - $breachedSla) / $totalSla) * 100, 1) : 100.0;

        $avgResHours = (clone $incQ)
            ->whereNotNull('resolved_at')
            ->whereNotNull('submitted_at')
            ->selectRaw('AVG(TIMESTAMPDIFF(HOUR, submitted_at, resolved_at)) as avg_h')
            ->value('avg_h');

        $riskCounts = (clone $incQ)
            ->select('priority_level', DB::raw('COUNT(*) as total'))
            ->groupBy('priority_level')
            ->pluck('total', 'priority_level');

        $wardBreakdown = (clone $incQ)
            ->join('wards', 'incidents.ward_id', '=', 'wards.id')
            ->select('wards.name', DB::raw('COUNT(incidents.id) as total'))
            ->groupBy('wards.id', 'wards.name')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        $categoryBreakdown = (clone $assetQ)
            ->join('asset_categories', 'assets.category_id', '=', 'asset_categories.id')
            ->select('asset_categories.name', DB::raw('COUNT(assets.id) as total'))
            ->groupBy('asset_categories.id', 'asset_categories.name')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        $budgets = (clone $budgetQ)->get();
        $approvedCents = $budgets->sum('approved_amount_cents');
        $reservedCents = $budgets->sum('reserved_amount_cents');
        $spentCents = $budgets->sum('spent_amount_cents') + $budgets->sum('committed_amount_cents');
        $remainingCents = $approvedCents - $reservedCents - $spentCents;

        $feedbackQ = IncidentFeedback::whereIn('incident_id', (clone $incQ)->select('id'));
        $feedbackCount = (clone $feedbackQ)->count();
        $satisfiedCount = (clone $feedbackQ)->where('is_resolved_satisfactorily', true)->count();

        $avgContractorScore = ContractorPerformance::when($municipalityId, fn ($q) => $q->where('municipality_id', $municipalityId))
            ->avg('overall_score');

        return [
            'healthIndex' => $healthIndex,
            'assetsCount' => $assets->count(),
            'operationalAssetsCount' => $assets->where('operational_status', AssetStatus::OPERATIONAL)->count(),
            'maintenanceAssetsCount' => $assets->where('operational_status', AssetStatus::UNDER_MAINTENANCE)->count(),
            'criticalAssetsCount' => $assets->where('condition', AssetCondition::CRITICAL)->count(),
            'incidentsCount' => $totalIncidents,
            'activeIncidentsCount' => $activeIncidents,
            'resolvedIncidentsCount' => $resolvedIncidents,
            'criticalIncidentsCount' => $criticalIncidents,
            'pendingInspectionsCount' => Inspection::when($municipalityId, fn ($q) => $q->where('municipality_id', $municipalityId))->whereNotIn('status', ['approved', 'rejected'])->count(),
            'activeWorkOrdersCount' => (clone $woQ)->whereNotIn('status', [WorkOrderStatus::COMPLETED->value, WorkOrderStatus::CANCELLED->value])->count(),
            'completedWorkOrdersCount' => (clone $woQ)->where('status', WorkOrderStatus::COMPLETED->value)->count(),
            'citizenReportersCount' => (clone $incQ)->distinct('reporter_id')->count('reporter_id'),
            'avgResolutionHours' => $avgResHours !== null ? round((float) $avgResHours, 1) : null,
            'slaCompliance' => $slaCompliance,
            'totalSlaCount' => $totalSla,
            'slaBreachesCount' => $breachedSla,
            'slaApproachingCount' => $approachingSla,
            'escalationsCount' => SlaEscalation::when($municipalityId, fn ($q) => $q->where('municipality_id', $municipalityId))->count(),
            'verifiedContractorsCount' => Contractor::when($municipalityId, fn ($q) => $q->where('municipality_id', $municipalityId))->where('verification_status', ContractorVerificationStatus::VERIFIED->value)->count(),
            'avgContractorScore' => $avgContractorScore !== null ? round((float) $avgContractorScore, 1) : null,
            'approvedBudgetCents' => $approvedCents,
            'reservedBudgetCents' => $reservedCents,
            'spentBudgetCents' => $spentCents,
            'remainingBudgetCents' => $remainingCents,
            'budgetUtilization' => $approvedCents > 0 ? round((($reservedCents + $spentCents) / $approvedCents) * 100, 1) : 0,
            'feedbackCount' => $feedbackCount,
            'satisfactionRate' => $feedbackCount > 0 ? round(($satisfiedCount / $feedbackCount) * 100, 1) : null,
            'incidentsByPriority' => $riskCounts,
            'wardBreakdown' => $wardBreakdown,
            'categoryBreakdown' => $categoryBreakdown,
        ];
    }
}
