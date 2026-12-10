@extends('layouts.app')
@section('title', 'My Incidents & Citizen Dashboard')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-0">My Infrastructure Reports</h3>
        <p class="text-muted mb-0">Track submitted complaints, upload evidence, and verify completed repairs</p>
    </div>
    <a href="{{ route('citizen.incidents.create') }}" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-lg me-1"></i>Report an Issue
    </a>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-2 col-6"><div class="card p-3"><div class="text-muted small">Total</div><div class="fs-4 fw-bold">{{ $stats['total'] }}</div></div></div>
    <div class="col-md-2 col-6"><div class="card p-3"><div class="text-muted small">Pending</div><div class="fs-4 fw-bold text-primary">{{ $stats['pending'] }}</div></div></div>
    <div class="col-md-2 col-6"><div class="card p-3"><div class="text-muted small">Accepted</div><div class="fs-4 fw-bold text-info">{{ $stats['accepted'] }}</div></div></div>
    <div class="col-md-2 col-6"><div class="card p-3"><div class="text-muted small">In Progress</div><div class="fs-4 fw-bold text-warning">{{ $stats['in_progress'] }}</div></div></div>
    <div class="col-md-2 col-6"><div class="card p-3"><div class="text-muted small">Resolved</div><div class="fs-4 fw-bold text-success">{{ $stats['resolved'] }}</div></div></div>
    <div class="col-md-2 col-6"><div class="card p-3"><div class="text-muted small">Reopened</div><div class="fs-4 fw-bold text-danger">{{ $stats['reopened'] }}</div></div></div>
</div>

<div class="card p-3">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Reference</th>
                    <th>Title</th>
                    <th>Category</th>
                    <th>Ward</th>
                    <th>Status</th>
                    <th>Submitted</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($incidents as $incident)
                    <tr>
                        <td><code>{{ $incident->reference_code }}</code></td>
                        <td>
                            <a href="{{ route('citizen.incidents.show', $incident) }}" class="fw-semibold text-decoration-none">{{ $incident->title }}</a>
                            <div class="small text-muted">{{ $incident->address ?? 'No address' }}</div>
                        </td>
                        <td>{{ $incident->category?->name }}</td>
                        <td>{{ $incident->ward?->name }}</td>
                        <td><span class="badge {{ $incident->status->badgeClass() }}">{{ $incident->status->label() }}</span></td>
                        <td>{{ $incident->created_at->format('Y-m-d') }}</td>
                        <td class="text-end">
                            <a href="{{ route('citizen.incidents.show', $incident) }}" class="btn btn-sm btn-outline-primary">Track</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">
                            You have not submitted any infrastructure reports yet.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $incidents->links() }}</div>
</div>
@endsection
