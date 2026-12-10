@extends('layouts.app')
@section('title', 'Citizen Portal')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h2 class="cf-page-title">Citizen Infrastructure Portal</h2>
        <p class="cf-page-subtitle">{{ $user->municipality?->name ?? 'Municipal Services' }} &bull; Track reports and verify repairs</p>
    </div>
    <a href="{{ route('citizen.incidents.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>Report an Issue</a>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3"><div class="cf-metric-card"><div class="cf-metric-label">Submitted Reports</div><div class="cf-metric-value mt-1">{{ $totalReports }}</div></div></div>
    <div class="col-md-3"><div class="cf-metric-card"><div class="cf-metric-label">Pending Review</div><div class="cf-metric-value mt-1 text-primary">{{ $pendingReports }}</div></div></div>
    <div class="col-md-3"><div class="cf-metric-card"><div class="cf-metric-label">In Progress</div><div class="cf-metric-value mt-1 text-warning">{{ $inProgressReports }}</div></div></div>
    <div class="col-md-3"><div class="cf-metric-card"><div class="cf-metric-label">Resolved</div><div class="cf-metric-value mt-1 text-success">{{ $resolvedReports }}</div></div></div>
</div>

<div class="card p-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="cf-section-title mb-0">Recent Incident Reports</h5>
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
                    <tr><td colspan="5" class="text-center cf-text-slate py-4">No reports submitted yet. Click "Report an Issue" to get started.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
