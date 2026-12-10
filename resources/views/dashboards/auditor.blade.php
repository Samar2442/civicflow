@extends('layouts.app')
@section('title', 'Auditor Read-Only Console')

@section('content')
<div class="card p-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h3 class="fw-bold mb-0">Independent Auditor Console</h3>
            <p class="text-muted small mb-0">Strict read-only operational & financial audit trail</p>
        </div>
        <span class="badge bg-secondary">Read-Only Access</span>
    </div>

    <div class="table-responsive">
        <table class="table table-sm align-middle">
            <thead>
                <tr>
                    <th>Timestamp</th>
                    <th>Action</th>
                    <th>Actor</th>
                    <th>Target</th>
                    <th>IP</th>
                </tr>
            </thead>
            <tbody>
                @forelse($auditLogs as $log)
                    <tr>
                        <td>{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                        <td><code>{{ $log->action }}</code></td>
                        <td>{{ $log->user?->email ?? 'System / Guest' }}</td>
                        <td>{{ $log->auditable_type ? class_basename($log->auditable_type) . '#' . $log->auditable_id : '-' }}</td>
                        <td>{{ $log->ip_address ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-muted text-center py-3">No audit logs found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $auditLogs->links() }}
</div>
@endsection
