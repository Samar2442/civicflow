@extends('layouts.app')
@section('title', 'Department Head Intelligence')

@section('content')
<section class="cf-intelligence-hero mb-4">
    <div class="row align-items-center g-4">
        <div class="col-lg-8">
            <span class="cf-hero-pill mb-2"><i class="bi bi-building"></i> {{ $department?->municipality?->name ?? 'Municipal Department' }}</span>
            <h2 class="text-white fw-bold mb-1">{{ $department?->name ?? 'Department' }} Operations</h2>
            <p class="mb-3" style="color: rgba(255,255,255,0.82);">Departmental incident triage, field inspections, work orders, and budget oversight</p>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('operations.inspections.index') }}" class="btn btn-light btn-sm fw-semibold">Inspections</a>
                <a href="{{ route('operations.work-orders.index') }}" class="btn btn-outline-light btn-sm">Work Orders</a>
            </div>
        </div>
        <div class="col-lg-4 text-center">
            <x-cf-health-gauge :percentage="$healthIndex" label="Dept Asset Health" :subtitle="$assetsCount . ' departmental asset(s)'" />
        </div>
    </div>
</section>

<div class="row g-3 mb-4">
    <div class="col-md-3"><x-cf-metric-card title="Department Incidents" :value="$incidentsCount" icon="bi-inbox" /></div>
    <div class="col-md-3"><x-cf-metric-card title="Pending Inspections" :value="$pendingInspectionsCount" icon="bi-clipboard2-check" iconBg="var(--cf-blue-soft)" iconColor="var(--cf-blue)" /></div>
    <div class="col-md-3"><x-cf-metric-card title="Active Work Orders" :value="$activeWorkOrdersCount" icon="bi-wrench-adjustable" iconBg="var(--cf-high-soft)" iconColor="var(--cf-high)" /></div>
    <div class="col-md-3"><x-cf-metric-card title="Remaining Budget" :value="'$' . number_format($departmentBudgetRemaining / 100, 2)" icon="bi-cash-stack" /></div>
</div>

<div class="cf-analytics-card">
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
                    <tr><td colspan="5"><x-cf-empty-state title="No department incidents" message="Assigned incidents will appear here." /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
