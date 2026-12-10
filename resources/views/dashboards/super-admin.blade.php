@extends('layouts.app')
@section('title', 'Super Admin Console')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h2 class="cf-page-title">Platform Governance Console</h2>
        <p class="cf-page-subtitle">Cross-municipality infrastructure, risk, SLA, and budget oversight</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('infrastructure.gis') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-map me-1"></i>GIS Twin</a>
        <a href="{{ route('sla.dashboard') }}" class="btn btn-primary btn-sm"><i class="bi bi-stopwatch me-1"></i>SLA Monitor</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="cf-metric-card">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="cf-metric-label">Total Incidents</span>
                <span class="cf-icon-box" style="background:var(--cf-royal-soft);color:var(--cf-royal);"><i class="bi bi-inbox"></i></span>
            </div>
            <div class="cf-metric-value">{{ $incidentsCount }}</div>
            <div class="small cf-text-slate mt-1">{{ $criticalIncidentsCount }} critical risk</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="cf-metric-card">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="cf-metric-label">Infrastructure Assets</span>
                <span class="cf-icon-box" style="background:var(--cf-cyan-soft);color:var(--cf-cyan);"><i class="bi bi-hdd-stack"></i></span>
            </div>
            <div class="cf-metric-value">{{ $assetsCount }}</div>
            <div class="small cf-text-slate mt-1">Across {{ $municipalitiesCount }} municipality(ies)</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="cf-metric-card">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="cf-metric-label">Active Work Orders</span>
                <span class="cf-icon-box" style="background:var(--cf-warning-soft);color:var(--cf-warning);"><i class="bi bi-wrench-adjustable"></i></span>
            </div>
            <div class="cf-metric-value">{{ $activeWorkOrdersCount }}</div>
            <div class="small cf-text-slate mt-1">{{ $slaBreachesCount }} SLA breached</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="cf-metric-card">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="cf-metric-label">Budget Utilization</span>
                <span class="cf-icon-box" style="background:var(--cf-success-soft);color:var(--cf-success);"><i class="bi bi-cash-stack"></i></span>
            </div>
            <div class="cf-metric-value">{{ $budgetUtilization }}%</div>
            <div class="small cf-text-slate mt-1">Committed + spent vs approved</div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="cf-section-title mb-0">3D Infrastructure & Risk Twin</h5>
                <span id="twin-tooltip-sa" class="badge bg-primary-subtle text-primary d-none"></span>
            </div>
            <div id="infra-twin-sa" style="height: 280px; width: 100%; border-radius: 10px; border: 1px solid var(--cf-divider);"></div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card p-4 h-100">
            <h5 class="cf-section-title mb-3">Incidents by Risk Classification</h5>
            <canvas id="saPriorityChart" height="220"></canvas>
        </div>
    </div>
</div>

<div class="card p-4">
    <h5 class="cf-section-title mb-3">Recent Platform Audit Trail</h5>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead><tr><th>Timestamp</th><th>Action</th><th>Actor</th><th>Municipality</th><th>IP</th></tr></thead>
            <tbody>
                @forelse($recentLogs as $log)
                    <tr>
                        <td class="cf-tabular">{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                        <td><code>{{ $log->action }}</code></td>
                        <td>{{ $log->user?->email ?? 'System' }}</td>
                        <td>{{ $log->municipality?->name ?? 'Platform' }}</td>
                        <td class="cf-tabular">{{ $log->ip_address ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center cf-text-slate py-4">No audit events recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script type="module">
    import { initInfraTwin } from @json(asset('js/three/infra-twin.js'));
    initInfraTwin('infra-twin-sa', @json(route('infrastructure.gis.assets')), 'twin-tooltip-sa');
</script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const data = @json($incidentsByPriority);
    new Chart(document.getElementById('saPriorityChart'), {
        type: 'bar',
        data: {
            labels: Object.keys(data).length ? Object.keys(data) : ['No Incidents'],
            datasets: [{
                label: 'Incidents',
                data: Object.keys(data).length ? Object.values(data) : [0],
                backgroundColor: ['#315EFB', '#18B6D9', '#E9A23B', '#E05252', '#8065D8'],
                borderRadius: 6
            }]
        },
        options: {
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, grid: { color: '#EEF2F6' } }, x: { grid: { display: false } } }
        }
    });
});
</script>
@endpush
