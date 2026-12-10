@extends('layouts.app')
@section('title', 'SLA Monitoring Dashboard')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-0">Autonomous SLA Monitoring</h3>
        <p class="text-muted mb-0">Real-time response & resolution deadline tracking</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('sla.policies') }}" class="btn btn-outline-primary btn-sm">SLA Policies</a>
        <a href="{{ route('sla.escalations') }}" class="btn btn-outline-danger btn-sm">Escalation History</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3"><div class="card p-3"><div class="text-muted small">On Track</div><div class="fs-3 fw-bold text-success">{{ $counts['on_track'] }}</div></div></div>
    <div class="col-md-3"><div class="card p-3"><div class="text-muted small">Approaching Deadline</div><div class="fs-3 fw-bold text-warning">{{ $counts['approaching'] }}</div></div></div>
    <div class="col-md-3"><div class="card p-3"><div class="text-muted small">Breached</div><div class="fs-3 fw-bold text-danger">{{ $counts['breached'] }}</div></div></div>
    <div class="col-md-3"><div class="card p-3"><div class="text-muted small">Paused (Exception)</div><div class="fs-3 fw-bold text-secondary">{{ $counts['paused'] }}</div></div></div>
</div>

<div class="card p-3">
    <div class="table-responsive">
        <table class="table table-sm align-middle">
            <thead><tr><th>Incident</th><th>Priority</th><th>Resolution Due</th><th>Escalation Level</th><th>Status</th><th>Exception</th></tr></thead>
            <tbody>
                @forelse($trackings as $t)
                    <tr>
                        <td><a href="{{ route('staff.incidents.show', $t->incident) }}"><code>{{ $t->incident->reference_code }}</code></a> — {{ $t->incident->title }}</td>
                        <td><span class="badge {{ $t->incident->priority_level->badgeClass() }}">{{ $t->incident->priority_level->label() }}</span></td>
                        <td>{{ $t->resolution_due_at->format('Y-m-d H:i') }} UTC</td>
                        <td>Level {{ $t->current_escalation_level }}</td>
                        <td><span class="badge bg-dark">{{ ucfirst(str_replace('_', ' ', $t->status)) }}</span></td>
                        <td>
                            @if(auth()->user()->hasPermission('sla.exception') && !$t->is_paused)
                                <form method="POST" action="{{ route('sla.trackings.pause', $t) }}" class="d-flex gap-1">
                                    @csrf
                                    <input type="text" name="reason" class="form-control form-control-sm" placeholder="Pause reason" required>
                                    <button type="submit" class="btn btn-outline-secondary btn-sm">Pause</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No active SLA trackings.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $trackings->links() }}
</div>
@endsection
