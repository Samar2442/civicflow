@extends('layouts.app')
@section('title', 'Contractor Portal')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h2 class="cf-page-title">Contractor Work Order Portal</h2>
        <p class="cf-page-subtitle">{{ $contractor?->business_name ?? $user->name }} &bull; {{ $user->municipality?->name }}</p>
    </div>
    <a href="{{ route('operations.work-orders.index') }}" class="btn btn-primary btn-sm">My Work Orders</a>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4"><div class="cf-metric-card"><div class="cf-metric-label">Active Assigned Work Orders</div><div class="cf-metric-value mt-1">{{ $assignedCount }}</div></div></div>
    <div class="col-md-4"><div class="cf-metric-card"><div class="cf-metric-label">Completed Work Orders</div><div class="cf-metric-value mt-1">{{ $completedCount }}</div></div></div>
    <div class="col-md-4"><div class="cf-metric-card"><div class="cf-metric-label">Performance Score</div><div class="cf-metric-value mt-1">{{ $performanceScore !== null ? $performanceScore . '/100' : 'N/A' }}</div></div></div>
</div>

<div class="card p-4">
    <h5 class="cf-section-title mb-3">Assigned Work Orders</h5>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead><tr><th>Reference</th><th>Title</th><th>Department</th><th>Status</th><th class="text-end">Action</th></tr></thead>
            <tbody>
                @forelse($workOrders as $wo)
                    <tr>
                        <td><code>{{ $wo->reference_code }}</code></td>
                        <td>{{ $wo->title }}</td>
                        <td>{{ $wo->department?->name }}</td>
                        <td><span class="badge {{ $wo->status->badgeClass() }}">{{ $wo->status->label() }}</span></td>
                        <td class="text-end"><a href="{{ route('operations.work-orders.show', $wo) }}" class="btn btn-sm btn-outline-primary">Open</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center cf-text-slate py-4">No work orders assigned yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
