@extends('layouts.app')
@section('title', 'Asset Inspection History')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-0">Asset Inspection History</h3>
        <p class="text-muted mb-0">Immutable field inspection log across accessible infrastructure</p>
    </div>
</div>

<div class="card p-3">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Asset</th>
                    <th>Inspector</th>
                    <th>Condition</th>
                    <th>Notes</th>
                    <th>Follow-Up</th>
                </tr>
            </thead>
            <tbody>
                @forelse($inspections as $insp)
                    <tr>
                        <td>{{ $insp->inspected_at->format('Y-m-d H:i') }}</td>
                        <td>
                            <a href="{{ route('assets.show', $insp->asset) }}"><code>{{ $insp->asset->asset_code }}</code></a>
                            <div class="small text-muted">{{ $insp->asset->name }}</div>
                        </td>
                        <td>{{ $insp->inspector?->name }}</td>
                        <td><span class="badge {{ $insp->condition_rating->badgeClass() }}">{{ $insp->condition_rating->label() }}</span></td>
                        <td>{{ $insp->notes }}</td>
                        <td>{{ $insp->follow_up_date?->format('Y-m-d') ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No inspection records found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $inspections->links() }}</div>
</div>
@endsection
