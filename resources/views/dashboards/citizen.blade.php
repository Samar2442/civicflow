@extends('layouts.app')
@section('title', 'Citizen Portal')

@section('content')
<section class="cf-intelligence-hero mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <span class="cf-hero-pill mb-2"><i class="bi bi-people"></i> Public Accountability Portal</span>
            <h2 class="text-white fw-bold mb-1">Welcome, {{ $user->name }}</h2>
            <p class="mb-0" style="color: rgba(255,255,255,0.82);">{{ $user->municipality?->name ?? 'Municipal Services' }} &bull; Report issues & verify community repairs</p>
        </div>
        <a href="{{ route('citizen.incidents.create') }}" class="btn btn-light btn-sm fw-semibold"><i class="bi bi-plus-lg me-1"></i>Report an Issue</a>
    </div>
</section>

<div class="row g-3 mb-4">
    <div class="col-md-3"><x-cf-metric-card title="Submitted Reports" :value="$totalReports" icon="bi-file-earmark-text" /></div>
    <div class="col-md-3"><x-cf-metric-card title="Pending Review" :value="$pendingReports" icon="bi-hourglass-split" iconBg="var(--cf-blue-soft)" iconColor="var(--cf-blue)" /></div>
    <div class="col-md-3"><x-cf-metric-card title="In Progress" :value="$inProgressReports" icon="bi-tools" iconBg="var(--cf-high-soft)" iconColor="var(--cf-high)" /></div>
    <div class="col-md-3"><x-cf-metric-card title="Resolved" :value="$resolvedReports" icon="bi-check-circle" /></div>
</div>

<div class="cf-analytics-card">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="cf-section-title mb-0">My Recent Incident Reports</h5>
        <a href="{{ route('citizen.incidents.index') }}" class="btn btn-sm btn-outline-secondary">View All</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead><tr><th>Reference</th><th>Title</th><th>Category</th><th>Status</th><th class="text-end">Action</th></tr></thead>
            <tbody>
                @forelse($recentReports as $rep)
                    <tr>
                        <td><code>{{ $rep->reference_code }}</code></td>
                        <td>{{ $rep->title }}</td>
                        <td>{{ $rep->category?->name }}</td>
                        <td><span class="badge {{ $rep->status->badgeClass() }}">{{ $rep->status->label() }}</span></td>
                        <td class="text-end"><a href="{{ route('citizen.incidents.show', $rep) }}" class="btn btn-sm btn-outline-primary">Track</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5"><x-cf-empty-state title="No reports submitted yet" message="Click 'Report an Issue' to submit an infrastructure report." /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
