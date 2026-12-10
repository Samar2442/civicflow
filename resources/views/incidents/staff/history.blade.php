@extends('layouts.app')
@section('title', 'Incident History Log')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="fw-bold mb-0">Incident Status History</h3>
    <a href="{{ route('staff.incidents.index') }}" class="btn btn-outline-secondary btn-sm">Back to Queue</a>
</div>

<div class="card p-3">
    <div class="table-responsive">
        <table class="table table-sm align-middle">
            <thead>
                <tr>
                    <th>Timestamp</th>
                    <th>Incident</th>
                    <th>Transition</th>
                    <th>Actor</th>
                    <th>Reason</th>
                </tr>
            </thead>
            <tbody>
                @forelse($history as $h)
                    <tr>
                        <td>{{ $h->recorded_at->format('Y-m-d H:i:s') }}</td>
                        <td><a href="{{ route('staff.incidents.show', $h->incident) }}"><code>{{ $h->incident->reference_code }}</code></a></td>
                        <td>{{ $h->previous_status?->label() ?? 'New' }} &rarr; <strong>{{ $h->new_status->label() }}</strong></td>
                        <td>{{ $h->actor?->name ?? 'System' }}</td>
                        <td>{{ $h->reason ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">No incident history found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $history->links() }}</div>
</div>
@endsection
