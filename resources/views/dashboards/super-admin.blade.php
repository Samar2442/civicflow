@extends('layouts.app')
@section('title', 'Super Admin Intelligence Console')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
        <h2 class="cf-page-title">Platform Intelligence Console</h2>
        <p class="cf-page-subtitle">Cross-municipality infrastructure health, risk, SLA, and financial governance</p>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2">
        <form method="GET" action="{{ route('dashboard.super-admin') }}" class="d-flex gap-2">
            <select name="municipality_id" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">All Municipalities ({{ $municipalitiesCount }})</option>
                @foreach($municipalities as $m)
                    <option value="{{ $m->id }}" @selected($selectedMunicipalityId == $m->id)>{{ $m->name }}</option>
                @endforeach
            </select>
        </form>
        <a href="{{ route('infrastructure.gis') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-map me-1"></i>GIS Twin</a>
        <a href="{{ route('sla.dashboard') }}" class="btn btn-primary btn-sm"><i class="bi bi-stopwatch me-1"></i>SLA Monitor</a>
    </div>
</div>

@include('dashboards.partials.intelligence-suite')

<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="cf-analytics-card">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="cf-section-title mb-0">3D Infrastructure & Risk Twin</h5>
                <span id="twin-tooltip-sa" class="badge bg-primary-subtle text-primary d-none"></span>
            </div>
            <div id="infra-twin-sa" style="height: 270px; width: 100%; border-radius: 14px; border: 1px solid var(--cf-border);"></div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="cf-analytics-card">
            <h5 class="cf-section-title mb-3">Recent Platform Audit Trail</h5>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead><tr><th>Time</th><th>Action</th><th>Actor</th><th>Municipality</th></tr></thead>
                    <tbody>
                        @forelse($recentLogs as $log)
                            <tr>
                                <td class="cf-tabular">{{ $log->created_at?->format('H:i:s') }}</td>
                                <td><code>{{ $log->action }}</code></td>
                                <td>{{ $log->user?->email ?? 'System' }}</td>
                                <td>{{ $log->municipality?->name ?? 'Platform' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center cf-text-slate py-4">No audit events recorded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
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
    const el = document.getElementById('cfIncidentSplitChart');
    if (el) {
        new Chart(el, {
            type: 'doughnut',
            data: {
                labels: ['Resolved', 'Active'],
                datasets: [{
                    data: [{{ $resolvedIncidentsCount }}, {{ $activeIncidentsCount }}],
                    backgroundColor: ['#087F5B', '#2563EB'],
                    borderWidth: 0
                }]
            },
            options: { cutout: '68%', plugins: { legend: { position: 'bottom' } } }
        });
    }
});
</script>
@endpush
