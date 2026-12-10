@extends('layouts.app')
@section('title', 'Duplicate Detection Review')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-0">Duplicate Complaint Review Queue</h3>
        <p class="text-muted mb-0">Human-in-the-loop review of potential duplicate infrastructure reports</p>
    </div>
</div>

<div class="card p-3">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Incoming Incident</th>
                    <th>Candidate Match</th>
                    <th>Confidence</th>
                    <th>Distance</th>
                    <th>Status</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($candidates as $cand)
                    <tr>
                        <td>
                            <a href="{{ route('staff.incidents.show', $cand->incident) }}"><code>{{ $cand->incident->reference_code }}</code></a>
                            <div class="small text-muted">{{ $cand->incident->title }}</div>
                        </td>
                        <td>
                            <a href="{{ route('staff.incidents.show', $cand->candidateIncident) }}"><code>{{ $cand->candidateIncident->reference_code }}</code></a>
                            <div class="small text-muted">{{ $cand->candidateIncident->title }}</div>
                        </td>
                        <td>
                            <strong>{{ $cand->total_score }}%</strong>
                            <span class="badge bg-info text-dark ms-1">{{ str_replace('_', ' ', ucfirst($cand->confidence_band)) }}</span>
                        </td>
                        <td>{{ $cand->distance_meters !== null ? $cand->distance_meters . 'm' : '-' }}</td>
                        <td><span class="badge bg-secondary">{{ ucfirst($cand->status) }}</span></td>
                        <td class="text-end">
                            <a href="{{ route('staff.duplicates.show', $cand) }}" class="btn btn-sm btn-outline-primary">Compare</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No duplicate candidates flagged.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $candidates->links() }}</div>
</div>
@endsection
