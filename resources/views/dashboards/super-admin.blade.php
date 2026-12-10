@extends('layouts.app')
@section('title', 'Super Admin Console')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-0">Platform Super Admin Console</h3>
        <p class="text-muted mb-0">Cross-municipality governance, RBAC oversight, and system audit trail</p>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card p-3">
            <div class="text-muted small">Municipalities</div>
            <div class="fs-3 fw-bold">{{ $municipalitiesCount }}</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card p-3">
            <div class="text-muted small">Wards</div>
            <div class="fs-3 fw-bold">{{ $wardsCount }}</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card p-3">
            <div class="text-muted small">Departments</div>
            <div class="fs-3 fw-bold">{{ $departmentsCount }}</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card p-3">
            <div class="text-muted small">Registered Users</div>
            <div class="fs-3 fw-bold">{{ $usersCount }}</div>
        </div>
    </div>
</div>

<div class="card p-4">
    <h5 class="fw-bold mb-3">Recent Platform Audit Events</h5>
    <div class="table-responsive">
        <table class="table table-sm align-middle">
            <thead>
                <tr>
                    <th>Timestamp</th>
                    <th>Action</th>
                    <th>Actor</th>
                    <th>Municipality</th>
                    <th>IP</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recentLogs as $log)
                    <tr>
                        <td>{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                        <td><code>{{ $log->action }}</code></td>
                        <td>{{ $log->user?->email ?? 'System / Guest' }}</td>
                        <td>{{ $log->municipality?->name ?? 'Platform' }}</td>
                        <td>{{ $log->ip_address ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-muted text-center py-3">No audit events recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
