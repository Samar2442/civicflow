@extends('layouts.app')
@section('title', 'Contractor Portal')

@section('content')
<section class="cf-intelligence-hero mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <span class="cf-hero-pill mb-2"><i class="bi bi-building-gear"></i> Contractor Execution Portal</span>
            <h2 class="text-white fw-bold mb-1">{{ $contractor?->business_name ?? $user->name }}</h2>
            <p class="mb-0" style="color: rgba(255,255,255,0.82);">{{ $user->municipality?->name }}</p>
        </div>
        <a href="{{ route('operations.work-orders.index') }}" class="btn btn-light btn-sm fw-semibold">My Work Orders</a>
    </div>
</section>

<div class="row g-3 mb-4">
    <div class="col-md-4"><x-cf-metric-card title="Active Work Orders" :value="$assignedCount" icon="bi-wrench-adjustable" iconBg="var(--cf-blue-soft)" iconColor="var(--cf-blue)" /></div>
    <div class="col-md-4"><x-cf-metric-card title="Completed Work Orders" :value="$completedCount" icon="bi-check2-circle" /></div>
    <div class="col-md-4"><x-cf-metric-card title="Performance Scorecard" :value="$performanceScore !== null ? $performanceScore . '/100' : 'N/A'" icon="bi-award" /></div>
</div>

<div class="cf-analytics-card">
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
                    <tr><td colspan="5"><x-cf-empty-state title="No assigned work orders" message="Approved work orders assigned to your company will appear here." /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
