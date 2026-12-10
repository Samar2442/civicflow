@extends('layouts.app')

@section('title', 'Municipal Accountability Analytics')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Municipal Performance & Accountability Analytics</h1>
        <p class="text-secondary mb-0">Live KPIs computed directly from operational, financial, and citizen verification records.</p>
    </div>
    @if(auth()->user()->hasPermission('analytics.export'))
        <div class="d-flex gap-2">
            <a href="{{ route('intelligence.analytics.export.csv') }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-filetype-csv me-1"></i> Export Sanitized CSV
            </a>
            <a href="{{ route('intelligence.analytics.export.print') }}" target="_blank" class="btn btn-primary btn-sm">
                <i class="bi bi-printer me-1"></i> Printable Report / PDF
            </a>
        </div>
    @endif
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="cf-card p-3">
            <div class="small text-secondary">Infrastructure Health Index</div>
            <div class="h3 fw-bold mb-0">{{ $kpis['infrastructure_health_index'] }}%</div>
            <div class="small text-secondary">{{ $kpis['total_assets'] }} active assets</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="cf-card p-3">
            <div class="small text-secondary">Incident Resolution Rate</div>
            <div class="h3 fw-bold mb-0">{{ $kpis['incident_resolution_rate'] }}%</div>
            <div class="small text-secondary">{{ $kpis['total_incidents'] }} total incidents</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="cf-card p-3">
            <div class="small text-secondary">SLA Compliance Rate</div>
            <div class="h3 fw-bold mb-0">{{ $kpis['sla_compliance_rate'] }}%</div>
            <div class="small text-secondary">{{ $kpis['critical_backlog'] }} critical backlog</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="cf-card p-3">
            <div class="small text-secondary">Budget Utilization</div>
            <div class="h3 fw-bold mb-0">{{ $kpis['budget_utilization_rate'] }}%</div>
            <div class="small text-secondary">Recurrence: {{ $kpis['repair_recurrence_rate'] }}%</div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="cf-card p-4 h-100">
            <h2 class="h5 fw-bold mb-3">Ward-Wise Incident & Asset Distribution</h2>
            @if($wardStats->isEmpty())
                <p class="text-secondary mb-0">No ward records available.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Ward</th>
                                <th>Assets</th>
                                <th>Incidents</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($wardStats as $ward)
                                <tr>
                                    <td class="fw-semibold">{{ $ward->name }}</td>
                                    <td>{{ $ward->assets_count }}</td>
                                    <td>{{ $ward->incidents_count }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="col-lg-6">
        <div class="cf-card p-4 h-100">
            <h2 class="h5 fw-bold mb-3">Departmental Workload & Efficiency</h2>
            @if($departmentStats->isEmpty())
                <p class="text-secondary mb-0">No department records available.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Department</th>
                                <th>Incidents</th>
                                <th>Work Orders</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($departmentStats as $dept)
                                <tr>
                                    <td class="fw-semibold">{{ $dept->name }}</td>
                                    <td>{{ $dept->incidents_count }}</td>
                                    <td>{{ $dept->work_orders_count }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
