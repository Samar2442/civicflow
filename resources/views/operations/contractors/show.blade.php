@extends('layouts.app')
@section('title', $contractor->business_name)

@section('content')
<div class="d-flex justify-content-between align-items-start mb-4">
    <div>
        <span class="badge bg-dark">{{ $contractor->reference_code }}</span>
        <span class="badge {{ $contractor->verification_status->badgeClass() }}">{{ $contractor->verification_status->label() }}</span>
        <h3 class="fw-bold mt-1 mb-0">{{ $contractor->business_name }}</h3>
        <p class="text-muted mb-0">Reg #: {{ $contractor->registration_number }} &bull; {{ $contractor->contact_person }}</p>
    </div>
    <a href="{{ route('operations.contractors.index') }}" class="btn btn-outline-secondary btn-sm">Back</a>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card p-4 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0">Performance Scorecard</h5>
                <form method="POST" action="{{ route('operations.contractors.recalculate', $contractor) }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-primary btn-sm">Recalculate</button>
                </form>
            </div>
            @if($perf = $contractor->performance)
                <div class="row g-2 text-center small">
                    <div class="col"><div class="border rounded p-2">Overall<br><strong class="fs-5">{{ $perf->overall_score }}</strong></div></div>
                    <div class="col"><div class="border rounded p-2">On-Time (25%)<br><strong>{{ $perf->on_time_score }}</strong></div></div>
                    <div class="col"><div class="border rounded p-2">Quality (30%)<br><strong>{{ $perf->quality_score }}</strong></div></div>
                    <div class="col"><div class="border rounded p-2">Rework (15%)<br><strong>{{ $perf->rework_score }}</strong></div></div>
                    <div class="col"><div class="border rounded p-2">Evidence (10%)<br><strong>{{ $perf->evidence_score }}</strong></div></div>
                </div>
            @endif
        </div>
    </div>

    <div class="col-lg-4">
        @can('verify', $contractor)
            <div class="card p-4">
                <h5 class="fw-bold mb-3">Verification Control</h5>
                <form method="POST" action="{{ route('operations.contractors.verify', $contractor) }}">
                    @csrf
                    <select name="verification_status" class="form-select form-select-sm mb-2" required>
                        @foreach($verificationStatuses as $vs)
                            <option value="{{ $vs->value }}" @selected($contractor->verification_status === $vs)>{{ $vs->label() }}</option>
                        @endforeach
                    </select>
                    <textarea name="verification_notes" rows="2" class="form-control form-control-sm mb-2" placeholder="Verification / suspension notes..."></textarea>
                    <button type="submit" class="btn btn-primary btn-sm w-100">Update Status</button>
                </form>
            </div>
        @endcan
    </div>
</div>
@endsection
