@extends('layouts.app')
@section('title', 'Field Officer Operations')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h2 class="cf-page-title">Field Officer Operations</h2>
        <p class="cf-page-subtitle">{{ $user->municipality?->name }} &bull; {{ $user->department?->name ?? 'General Operations' }}</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('infrastructure.gis') }}" class="btn btn-outline-secondary btn-sm">GIS Map</a>
        <a href="{{ route('operations.inspections.index') }}" class="btn btn-primary btn-sm">All Inspections</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4"><div class="cf-metric-card"><div class="cf-metric-label">My Open Inspections</div><div class="cf-metric-value mt-1">{{ $assignedInspectionsCount }}</div></div></div>
    <div class="col-md-4"><div class="cf-metric-card"><div class="cf-metric-label">Work Orders Awaiting Verification</div><div class="cf-metric-value mt-1">{{ $pendingVerificationsCount }}</div></div></div>
    <div class="col-md-4"><div class="cf-metric-card"><div class="cf-metric-label">Municipal Assets</div><div class="cf-metric-value mt-1">{{ $assetsCount }}</div></div></div>
</div>

<div class="card p-4">
    <h5 class="cf-section-title mb-3">My Assigned Field Inspections</h5>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead><tr><th>Inspection</th><th>Incident</th><th>Ward</th><th>Status</th><th class="text-end">Action</th></tr></thead>
            <tbody>
                @forelse($assignedInspections as $insp)
                    <tr>
                        <td><code>{{ $insp->reference_code }}</code></td>
                        <td>{{ $insp->incident?->title }}</td>
                        <td>{{ $insp->ward?->name }}</td>
                        <td><span class="badge {{ $insp->status->badgeClass() }}">{{ $insp->status->label() }}</span></td>
                        <td class="text-end"><a href="{{ route('operations.inspections.show', $insp) }}" class="btn btn-sm btn-outline-primary">Open</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center cf-text-slate py-4">No inspections currently assigned to you.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
