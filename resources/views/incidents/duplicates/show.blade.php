@extends('layouts.app')
@section('title', 'Duplicate Comparison')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-0">Duplicate Comparison: {{ $candidate->total_score }}% Match</h3>
        <p class="text-muted mb-0">Band: <strong>{{ str_replace('_', ' ', ucfirst($candidate->confidence_band)) }}</strong> &bull; Distance: {{ $candidate->distance_meters }}m</p>
    </div>
    <a href="{{ route('staff.duplicates.index') }}" class="btn btn-outline-secondary btn-sm">Back to Queue</a>
</div>

<div class="card p-3 mb-4">
    <h6 class="fw-bold mb-2">Signal Breakdown</h6>
    <div class="row g-2 small text-center">
        <div class="col"><div class="border rounded p-2">Geo (35%): <strong>{{ $candidate->geo_score }}</strong></div></div>
        <div class="col"><div class="border rounded p-2">Category (20%): <strong>{{ $candidate->category_score }}</strong></div></div>
        <div class="col"><div class="border rounded p-2">Text (20%): <strong>{{ $candidate->text_score }}</strong></div></div>
        <div class="col"><div class="border rounded p-2">Image (20%): <strong>{{ $candidate->image_score }}</strong></div></div>
        <div class="col"><div class="border rounded p-2">Time (5%): <strong>{{ $candidate->time_score }}</strong></div></div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-6">
        <div class="card p-4 h-100">
            <span class="badge bg-primary align-self-start mb-2">Incoming: {{ $candidate->incident->reference_code }}</span>
            <h5 class="fw-bold">{{ $candidate->incident->title }}</h5>
            <p class="small">{{ $candidate->incident->description }}</p>
            <div class="small text-muted">Coords: <code>{{ $candidate->incident->latitude }}, {{ $candidate->incident->longitude }}</code></div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card p-4 h-100">
            <span class="badge bg-dark align-self-start mb-2">Existing: {{ $candidate->candidateIncident->reference_code }}</span>
            <h5 class="fw-bold">{{ $candidate->candidateIncident->title }}</h5>
            <p class="small">{{ $candidate->candidateIncident->description }}</p>
            <div class="small text-muted">Coords: <code>{{ $candidate->candidateIncident->latitude }}, {{ $candidate->candidateIncident->longitude }}</code></div>
        </div>
    </div>
</div>

<div class="card p-4">
    <h5 class="fw-bold mb-3">Record Review Decision</h5>
    <form method="POST" action="{{ route('staff.duplicates.review', $candidate) }}">
        @csrf
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label small">Decision *</label>
                <select name="decision" class="form-select form-select-sm" required>
                    <option value="confirmed_duplicate">Confirmed Duplicate (Link to Canonical)</option>
                    <option value="linked_related">Related Issue (Keep Separate)</option>
                    <option value="independent">Independent Incident (Reject Match)</option>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label small">Review Reason *</label>
                <input type="text" name="reason" class="form-control form-control-sm" placeholder="Document verification rationale..." required>
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-primary btn-sm w-100">Submit Decision</button>
            </div>
        </div>
    </form>
</div>
@endsection
