@extends('layouts.app')
@section('title', 'Auditor Read-Only Console')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h2 class="cf-page-title">Independent Auditor Console</h2>
        <p class="cf-page-subtitle">Strict read-only operational, financial, and SLA audit trail</p>
    </div>
    <span class="badge bg-primary-subtle text-primary px-3 py-2">Read-Only Access</span>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4"><div class="cf-metric-card"><div class="cf-metric-label">Department Budgets</div><div class="cf-metric-value mt-1">{{ $budgetsCount }}</div></div></div>
    <div class="col-md-4"><div class="cf-metric-card"><div class="cf-metric-label">Verified Paid Expenditures</div><div class="cf-metric-value mt-1">${{ number_format($expendituresTotalCents / 100, 2) }}</div></div></div>
    <div class="col-md-4"><div class="cf-metric-card"><div class="cf-metric-label">SLA Escalations</div><div class="cf-metric-value mt-1">{{ $escalationsCount }}</div></div></div>
</div>

<div class="card p-4">
    <h5 class="cf-section-title mb-3">Immutable Audit Log</h5>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead><tr><th>Timestamp</th><th>Action</th><th>Actor</th><th>Target</th><th>IP</th></tr></thead>
            <tbody>
                @forelse($auditLogs as $log)
                    <tr>
                        <td class="cf-tabular">{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                        <td><code>{{ $log->action }}</code></td>
                        <td>{{ $log->user?->email ?? 'System' }}</td>
                        <td>{{ $log->auditable_type ? class_basename($log->auditable_type) . '#' . $log->auditable_id : '-' }}</td>
                        <td class="cf-tabular">{{ $log->ip_address ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center cf-text-slate py-4">No audit logs found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $auditLogs->links() }}</div>
</div>
@endsection
