@extends('layouts.app')
@section('title', 'Department Head Workspace')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h2 class="cf-page-title">{{ $department?->name ?? 'Department' }} Operations</h2>
        <p class="cf-page-subtitle">{{ $department?->municipality?->name ?? 'Municipal Department' }}</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('operations.inspections.index') }}" class="btn btn-outline-secondary btn-sm">Inspections</a>
        <a href="{{ route('operations.work-orders.index') }}" class="btn btn-primary btn-sm">Work Orders</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3"><div class="cf-metric-card"><div class="cf-metric-label">Department Incidents</div><div class="cf-metric-value mt-1">{{ $incidentsCount }}</div></div></div>
    <div class="col-md-3"><div class="cf-metric-card"><div class="cf-metric-label">Pending Inspections</div><div class="cf-metric-value mt-1">{{ $pendingInspectionsCount }}</div></div></div>
    <div class="col-md-3"><div class="cf-metric-card"><div class="cf-metric-label">Active Work Orders</div><div class="cf-metric-value mt-1">{{ $activeWorkOrdersCount }}</div></div></div>
    <div class="col-md-3"><div class="cf-metric-card"><div class="cf-metric-label">Remaining Dept Budget</div><div class="cf-metric-value mt-1">${{ number_format($departmentBudgetRemaining / 100, 2) }}</div></div></div>
</div>

<div class="card p-4">
    <h5 class="cf-section-title mb-3">Recent Department Incidents</h5>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead><tr><th>Reference</th><th>Title</th><th>Priority</th><th>Status</th><th class="text-end">Action</th></tr></thead>
            <tbody>
                @forelse($recentIncidents as $inc)
                    <tr>
                        <td><code>{{ $inc->reference_code }}</code></td>
                        <td>{{ $inc->title }}</td>
                        <td><span class="badge {{ $inc->priority_level->badgeClass() }}">{{ $inc->priority_level->label() }}</span></td>
                        <td><span class="badge {{ $inc->status->badgeClass() }}">{{ $inc->status->label() }}</span></td>
                        <td class="text-end"><a href="{{ route('staff.incidents.show', $inc) }}" class="btn btn-sm btn-outline-primary">Review</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center cf-text-slate py-4">No department incidents assigned yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
