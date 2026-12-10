@extends('layouts.app')

@section('title', 'Community Verification Portal')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Community Repair Verification</h1>
        <p class="text-secondary mb-0">Verify completed municipal repairs in your area. Conflicting community feedback automatically flags incidents for official reinspection.</p>
    </div>
</div>

@if($incidents->isEmpty())
    <div class="cf-card p-5 text-center text-secondary">
        <i class="bi bi-people fs-1 d-block mb-2"></i>
        No incidents are currently awaiting community verification.
    </div>
@else
    <div class="row g-4">
        @foreach($incidents as $incident)
            @php $summary = $summaries[$incident->id] ?? ['total' => 0, 'repair_complete' => 0, 'issue_persists' => 0, 'poor_quality' => 0]; @endphp
            <div class="col-lg-6">
                <div class="cf-card p-4 h-100">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                        <span class="badge bg-primary-subtle text-primary">{{ $incident->reference_code }}</span>
                        <span class="badge bg-light text-dark border text-uppercase">{{ str_replace('_', ' ', $incident->status->value ?? $incident->status) }}</span>
                    </div>
                    <h2 class="h5 fw-bold mb-1">{{ $incident->title }}</h2>
                    <div class="small text-secondary mb-3">
                        {{ $incident->category?->name }} · {{ $incident->ward?->name ?? 'Municipal' }} · {{ $incident->address }}
                    </div>

                    <div class="row g-2 text-center mb-3">
                        <div class="col-4">
                            <div class="p-2 rounded bg-light">
                                <div class="fw-bold text-success">{{ $summary['repair_complete'] }}</div>
                                <div class="small text-secondary">Complete</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-2 rounded bg-light">
                                <div class="fw-bold text-danger">{{ $summary['issue_persists'] }}</div>
                                <div class="small text-secondary">Issue Persists</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-2 rounded bg-light">
                                <div class="fw-bold text-warning">{{ $summary['poor_quality'] }}</div>
                                <div class="small text-secondary">Poor Quality</div>
                            </div>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('community.verification.store', $incident) }}">
                        @csrf
                        <div class="row g-2">
                            <div class="col-md-5">
                                <select name="verification_status" class="form-select form-select-sm" required>
                                    <option value="repair_complete">Repair Appears Complete</option>
                                    <option value="issue_persists">Issue Still Exists</option>
                                    <option value="poor_quality">Poor Quality Work</option>
                                </select>
                            </div>
                            <div class="col-md-5">
                                <input type="text" name="comments" class="form-control form-control-sm" placeholder="Optional observation..." maxlength="2000">
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-primary btn-sm w-100">Submit</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        @endforeach
    </div>

    <div class="mt-4">{{ $incidents->links() }}</div>
@endif
@endsection
