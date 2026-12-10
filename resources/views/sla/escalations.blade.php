@extends('layouts.app')
@section('title', 'SLA Escalation History')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="fw-bold mb-0">SLA Escalation History</h3>
    <a href="{{ route('sla.dashboard') }}" class="btn btn-outline-secondary btn-sm">SLA Dashboard</a>
</div>

<div class="card p-3">
    <table class="table table-sm align-middle">
        <thead><tr><th>Timestamp</th><th>Incident</th><th>Escalation</th><th>Notified</th><th>Reason</th></tr></thead>
        <tbody>
            @forelse($escalations as $e)
                <tr>
                    <td>{{ $e->escalated_at->format('Y-m-d H:i') }}</td>
                    <td><a href="{{ route('staff.incidents.show', $e->incident) }}"><code>{{ $e->incident->reference_code }}</code></a></td>
                    <td>Level {{ $e->previous_level }} &rarr; <strong>Level {{ $e->new_level }}</strong></td>
                    <td>{{ $e->notifiedUser?->email ?? 'Unassigned' }}</td>
                    <td>{{ $e->reason }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted py-4">No SLA escalations recorded.</td></tr>
            @endforelse
        </tbody>
    </table>
    {{ $escalations->links() }}
</div>
@endsection
