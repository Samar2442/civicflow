@extends('layouts.app')
@section('title', 'Contractor Registry')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-0">Contractor Registry & Accountability</h3>
        <p class="text-muted mb-0">Verified municipal contractors and transparent performance scorecards</p>
    </div>
    @can('manage', \App\Models\Contractor::class)
        <a href="{{ route('operations.contractors.create') }}" class="btn btn-primary btn-sm">Register Contractor</a>
    @endcan
</div>

<div class="card p-3">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Reference</th>
                    <th>Business Name</th>
                    <th>Contact</th>
                    <th>Verification</th>
                    <th>Score</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($contractors as $ctr)
                    <tr>
                        <td><code>{{ $ctr->reference_code }}</code></td>
                        <td>{{ $ctr->business_name }}</td>
                        <td>{{ $ctr->contact_person }} ({{ $ctr->phone }})</td>
                        <td><span class="badge {{ $ctr->verification_status->badgeClass() }}">{{ $ctr->verification_status->label() }}</span></td>
                        <td><strong>{{ $ctr->performance?->overall_score ?? 'N/A' }}</strong></td>
                        <td class="text-end"><a href="{{ route('operations.contractors.show', $ctr) }}" class="btn btn-sm btn-outline-primary">Profile</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No contractors registered.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $contractors->links() }}</div>
</div>
@endsection
