@extends('layouts.app')
@section('title', 'Field Officer Operations')

@section('content')
<section class="cf-intelligence-hero mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <span class="cf-hero-pill mb-2"><i class="bi bi-geo-alt"></i> Field Operations</span>
            <h2 class="text-white fw-bold mb-1">Field Officer Workspace</h2>
            <p class="mb-0" style="color: rgba(255,255,255,0.82);">{{ $user->municipality?->name }} &bull; {{ $user->department?->name ?? 'General Operations' }}</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('infrastructure.gis') }}" class="btn btn-outline-light btn-sm">GIS Map</a>
            <a href="{{ route('operations.inspections.index') }}" class="btn btn-light btn-sm fw-semibold">All Inspections</a>
        </div>
    </div>
</section>

<div class="row g-3 mb-4">
    <div class="col-md-4"><x-cf-metric-card title="My Open Inspections" :value="$assignedInspectionsCount" icon="bi-clipboard2-check" /></div>
    <div class="col-md-4"><x-cf-metric-card title="Awaiting Verification" :value="$pendingVerificationsCount" icon="bi-patch-check" iconBg="var(--cf-blue-soft)" iconColor="var(--cf-blue)" /></div>
    <div class="col-md-4"><x-cf-metric-card title="Municipal Assets" :value="$assetsCount" icon="bi-hdd-stack" /></div>
</div>

<div class="cf-analytics-card">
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
                    <tr><td colspan="5"><x-cf-empty-state title="No assigned inspections" message="Scheduled field inspections assigned to you will appear here." /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
