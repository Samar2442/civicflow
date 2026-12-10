@extends('layouts.app')
@section('title', 'Municipal Admin Intelligence')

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

@include('dashboards.partials.intelligence-suite')

<div class="row g-4 mb-4">
    <div class="col-lg-5">
        <div class="cf-analytics-card">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="cf-section-title mb-0">3D Municipal Risk Twin</h5>
                <span id="twin-tooltip-ma" class="badge bg-primary-subtle text-primary d-none"></span>
            </div>
            <div id="infra-twin-ma" style="height: 270px; width: 100%; border-radius: 14px; border: 1px solid var(--cf-border);"></div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="cf-analytics-card">
            <h5 class="cf-section-title mb-3">Municipality User & Role Governance</h5>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead><tr><th>Name</th><th>Email</th><th>Roles</th><th>Assign Role</th></tr></thead>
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
                                            <select name="role_id" class="form-select form-select-sm" style="max-width: 180px;">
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
