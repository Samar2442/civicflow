<?php

namespace App\Http\Controllers;

use App\Enums\RoleSlug;
use App\Http\Requests\Admin\AssignUserRoleRequest;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Municipality;
use App\Models\Role;
use App\Models\User;
use App\Models\Ward;
use App\Services\UserRoleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
        return view('dashboards.super-admin', [
            'municipalitiesCount' => Municipality::count(),
            'departmentsCount' => Department::count(),
            'wardsCount' => Ward::count(),
            'usersCount' => User::count(),
            'recentLogs' => AuditLog::with(['user', 'municipality'])->latest('created_at')->limit(10)->get(),
        ]);
    }

    public function municipalAdmin(Request $request): View
    {
        $municipalityId = $request->user()->municipality_id;
        $municipality = Municipality::findOrFail($municipalityId);

        return view('dashboards.municipal-admin', [
            'municipality' => $municipality,
            'wardsCount' => Ward::where('municipality_id', $municipalityId)->count(),
            'departmentsCount' => Department::where('municipality_id', $municipalityId)->count(),
            'users' => User::with('roles')->where('municipality_id', $municipalityId)->orderBy('name')->get(),
            'roles' => Role::where('slug', '!=', RoleSlug::SUPER_ADMIN->value)->orderBy('name')->get(),
        ]);
    }

    public function departmentHead(Request $request): View
    {
        $department = Department::with('municipality')->find($request->user()->department_id);

        return view('dashboards.department-head', [
            'department' => $department,
        ]);
    }

    public function fieldOfficer(Request $request): View
    {
        return view('dashboards.field-officer', [
            'user' => $request->user()->load(['municipality', 'department']),
        ]);
    }

    public function contractor(Request $request): View
    {
        return view('dashboards.contractor', [
            'user' => $request->user()->load('municipality'),
        ]);
    }

    public function citizen(Request $request): View
    {
        return view('dashboards.citizen', [
            'user' => $request->user()->load('municipality'),
        ]);
    }

    public function auditor(Request $request): View
    {
        $user = $request->user();
        $query = AuditLog::with(['user', 'municipality'])->latest('created_at');

        if (! $user->isSuperAdmin()) {
            $query->where('municipality_id', $user->municipality_id);
        }

        return view('dashboards.auditor', [
            'auditLogs' => $query->paginate(20),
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
