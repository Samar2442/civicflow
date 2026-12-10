@extends('layouts.app')
@section('title', 'Municipal Admin Dashboard')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h2 class="cf-page-title">{{ $municipality->name }}</h2>
        <p class="cf-page-subtitle">Municipality Code: <code>{{ $municipality->code }}</code> &bull; {{ $wardsCount }} wards &bull; {{ $departmentsCount }} departments</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('municipalities.show', $municipality) }}" class="btn btn-outline-secondary btn-sm">Wards & Departments</a>
        <a href="{{ route('staff.risk.queue') }}" class="btn btn-primary btn-sm">Risk Priority Queue</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3"><div class="cf-metric-card"><div class="cf-metric-label">Incidents</div><div class="cf-metric-value mt-1">{{ $incidentsCount }}</div><div class="small text-danger mt-1">{{ $criticalIncidentsCount }} critical</div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="cf-metric-card"><div class="cf-metric-label">Registered Assets</div><div class="cf-metric-value mt-1">{{ $assetsCount }}</div><div class="small cf-text-slate mt-1">GIS spatial registry</div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="cf-metric-card"><div class="cf-metric-label">Active Work Orders</div><div class="cf-metric-value mt-1">{{ $activeWorkOrdersCount }}</div><div class="small cf-text-slate mt-1">{{ $slaBreachesCount }} SLA breaches</div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="cf-metric-card"><div class="cf-metric-label">Budget Utilization</div><div class="cf-metric-value mt-1">{{ $budgetUtilization }}%</div><div class="small cf-text-slate mt-1">FY {{ now()->year }}</div></div></div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="cf-section-title mb-0">3D Municipal Infrastructure Twin</h5>
                <span id="twin-tooltip-ma" class="badge bg-primary-subtle text-primary d-none"></span>
            </div>
            <div id="infra-twin-ma" style="height: 260px; width: 100%; border-radius: 10px; border: 1px solid var(--cf-divider);"></div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card p-4 h-100">
            <h5 class="cf-section-title mb-3">Incident Priority Breakdown</h5>
            <canvas id="maPriorityChart" height="200"></canvas>
        </div>
    </div>
</div>

<div class="card p-4">
    <h5 class="cf-section-title mb-3">Municipality User & Role Management</h5>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead><tr><th>Name</th><th>Email</th><th>Assigned Roles</th><th>Assign Role</th></tr></thead>
            <tbody>
                @foreach($users as $target)
                    <tr>
                        <td class="fw-medium">{{ $target->name }}</td>
                        <td class="cf-text-slate">{{ $target->email }}</td>
                        <td>@foreach($target->roles as $r)<span class="badge bg-primary-subtle text-primary me-1">{{ $r->name }}</span>@endforeach</td>
                        <td>
                            @if($target->id !== auth()->id())
                                <form method="POST" action="{{ route('admin.users.roles.assign', $target) }}" class="d-flex gap-2">
                                    @csrf
                                    <select name="role_id" class="form-select form-select-sm" style="max-width: 200px;">
                                        @foreach($roles as $role)<option value="{{ $role->id }}">{{ $role->name }}</option>@endforeach
                                    </select>
                                    <button type="submit" class="btn btn-sm btn-primary">Assign</button>
                                </form>
                            @else
                                <span class="small cf-text-slate">Self-modification blocked</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script type="module">
    import { initInfraTwin } from @json(asset('js/three/infra-twin.js'));
    initInfraTwin('infra-twin-ma', @json(route('infrastructure.gis.assets')), 'twin-tooltip-ma');
</script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const data = @json($incidentsByPriority);
    new Chart(document.getElementById('maPriorityChart'), {
        type: 'doughnut',
        data: {
            labels: Object.keys(data).length ? Object.keys(data) : ['None'],
            datasets: [{
                data: Object.keys(data).length ? Object.values(data) : [1],
                backgroundColor: ['#315EFB', '#18B6D9', '#E9A23B', '#E05252', '#16A36A']
            }]
        }
    });
});
</script>
@endpush
