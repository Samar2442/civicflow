<?php

namespace App\Http\Controllers;

use App\Enums\IncidentStatus;
use App\Enums\PriorityLevel;
use App\Enums\RoleSlug;
use App\Enums\WorkOrderStatus;
use App\Http\Requests\Admin\AssignUserRoleRequest;
use App\Models\Asset;
use App\Models\AuditLog;
use App\Models\Budget;
use App\Models\Contractor;
use App\Models\Department;
use App\Models\Expenditure;
use App\Models\Incident;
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

    public function superAdmin(): View
    {
        $approvedBudget = Budget::sum('approved_amount_cents');
        $spentBudget = Budget::sum('spent_amount_cents') + Budget::sum('committed_amount_cents');

        return view('dashboards.super-admin', [
            'municipalitiesCount' => Municipality::count(),
            'assetsCount' => Asset::count(),
            'incidentsCount' => Incident::count(),
            'criticalIncidentsCount' => Incident::where('priority_level', PriorityLevel::CRITICAL->value)->count(),
            'activeWorkOrdersCount' => WorkOrder::whereNotIn('status', [WorkOrderStatus::COMPLETED->value, WorkOrderStatus::CANCELLED->value])->count(),
            'slaBreachesCount' => SlaTracking::where('status', 'breached')->count(),
            'budgetUtilization' => $approvedBudget > 0 ? round(($spentBudget / $approvedBudget) * 100, 1) : 0,
            'incidentsByPriority' => Incident::select('priority_level', DB::raw('COUNT(*) as total'))->groupBy('priority_level')->pluck('total', 'priority_level'),
            'recentLogs' => AuditLog::with(['user', 'municipality'])->latest('created_at')->limit(8)->get(),
        ]);
    }

    public function municipalAdmin(Request $request): View
    {
        $municipalityId = $request->user()->municipality_id;
        $municipality = Municipality::findOrFail($municipalityId);

        $approvedBudget = Budget::where('municipality_id', $municipalityId)->sum('approved_amount_cents');
        $usedBudget = Budget::where('municipality_id', $municipalityId)->sum('spent_amount_cents')
            + Budget::where('municipality_id', $municipalityId)->sum('committed_amount_cents');

        return view('dashboards.municipal-admin', [
            'municipality' => $municipality,
            'wardsCount' => Ward::where('municipality_id', $municipalityId)->count(),
            'departmentsCount' => Department::where('municipality_id', $municipalityId)->count(),
            'assetsCount' => Asset::where('municipality_id', $municipalityId)->count(),
            'incidentsCount' => Incident::where('municipality_id', $municipalityId)->count(),
            'criticalIncidentsCount' => Incident::where('municipality_id', $municipalityId)->where('priority_level', PriorityLevel::CRITICAL->value)->count(),
            'activeWorkOrdersCount' => WorkOrder::where('municipality_id', $municipalityId)->whereNotIn('status', [WorkOrderStatus::COMPLETED->value, WorkOrderStatus::CANCELLED->value])->count(),
            'slaBreachesCount' => SlaTracking::where('municipality_id', $municipalityId)->where('status', 'breached')->count(),
            'budgetUtilization' => $approvedBudget > 0 ? round(($usedBudget / $approvedBudget) * 100, 1) : 0,
            'incidentsByPriority' => Incident::where('municipality_id', $municipalityId)->select('priority_level', DB::raw('COUNT(*) as total'))->groupBy('priority_level')->pluck('total', 'priority_level'),
            'users' => User::with('roles')->where('municipality_id', $municipalityId)->orderBy('name')->get(),
            'roles' => Role::where('slug', '!=', RoleSlug::SUPER_ADMIN->value)->orderBy('name')->get(),
        ]);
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

        return view('dashboards.department-head', [
            'department' => $department,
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
}
