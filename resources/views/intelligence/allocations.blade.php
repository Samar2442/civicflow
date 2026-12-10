@extends('layouts.app')

@section('title', 'Smart Resource Allocation')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Smart Resource Allocation & Workload Balancing</h1>
        <p class="text-secondary mb-0">Explainable officer & department assignment recommendations. Critical reassignments always require authorized human approval.</p>
    </div>
    <form method="POST" action="{{ route('intelligence.allocations.generate') }}">
        @csrf
        <button type="submit" class="btn btn-primary btn-sm">
            <i class="bi bi-diagram-3 me-1"></i> Generate Recommendations
        </button>
    </form>
</div>

@if($recommendations->isEmpty())
    <div class="cf-card p-5 text-center text-secondary">
        <i class="bi bi-people-fill fs-1 d-block mb-2"></i>
        No allocation recommendations generated yet.
    </div>
@else
    <div class="cf-card p-4">
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Incident</th>
                        <th>Recommended Assignment</th>
                        <th>Explainable Rationale</th>
                        <th>Status</th>
                        <th>Decision</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($recommendations as $rec)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $rec->incident?->reference_code }}</div>
                                <div class="small text-secondary">{{ $rec->incident?->title }}</div>
                            </td>
                            <td class="small">
                                <div>Dept: <strong>{{ $rec->recommendedDepartment?->name ?? 'Unchanged' }}</strong></div>
                                <div>Officer: <strong>{{ $rec->recommendedOfficer?->name ?? 'None Available' }}</strong></div>
                            </td>
                            <td class="small text-secondary">{{ $rec->rationale }}</td>
                            <td>
                                <span class="badge text-uppercase {{ $rec->approval_status === 'approved' ? 'bg-success-subtle text-success' : ($rec->approval_status === 'rejected' ? 'bg-danger-subtle text-danger' : 'bg-warning-subtle text-warning') }}">
                                    {{ $rec->approval_status }}
                                </span>
                            </td>
                            <td>
                                @if($rec->approval_status === 'pending' && auth()->user()->hasPermission('allocation.approve'))
                                    <div class="d-flex gap-1">
                                        <form method="POST" action="{{ route('intelligence.allocations.decide', $rec) }}">
                                            @csrf
                                            <input type="hidden" name="decision" value="approved">
                                            <button type="submit" class="btn btn-sm btn-success">Approve</button>
                                        </form>
                                        <form method="POST" action="{{ route('intelligence.allocations.decide', $rec) }}">
                                            @csrf
                                            <input type="hidden" name="decision" value="rejected">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Reject</button>
                                        </form>
                                    </div>
                                @else
                                    <span class="small text-secondary">{{ $rec->approver?->name ?? '—' }}</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $recommendations->links() }}</div>
    </div>
@endif
@endsection
