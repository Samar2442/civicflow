@extends('layouts.app')
@section('title', 'Auditor Read-Only Console')

@section('content')
<section class="cf-intelligence-hero mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <span class="cf-hero-pill mb-2"><i class="bi bi-shield-check"></i> Independent Audit & Oversight</span>
            <h2 class="text-white fw-bold mb-1">Municipal Audit Console</h2>
            <p class="mb-0" style="color: rgba(255,255,255,0.82);">Strict read-only financial, operational, and SLA accountability ledger</p>
        </div>
        <span class="cf-hero-pill">Read-Only Access</span>
    </div>
</section>

<div class="row g-3 mb-4">
    <div class="col-md-4"><x-cf-metric-card title="Department Budgets" :value="$budgetsCount" icon="bi-journal-check" /></div>
    <div class="col-md-4"><x-cf-metric-card title="Verified Paid Expenditures" :value="'$' . number_format($expendituresTotalCents / 100, 2)" icon="bi-cash-coin" iconBg="var(--cf-blue-soft)" iconColor="var(--cf-blue)" /></div>
    <div class="col-md-4"><x-cf-metric-card title="SLA Escalations" :value="$escalationsCount" icon="bi-stopwatch" iconBg="var(--cf-critical-soft)" iconColor="var(--cf-critical)" /></div>
</div>

<div class="cf-analytics-card">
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
                    <tr><td colspan="5"><x-cf-empty-state title="No audit logs" message="Security and operational events will appear here." /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $auditLogs->links() }}</div>
</div>
@endsection
