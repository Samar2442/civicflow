@extends('layouts.app')
@section('title', $incident->reference_code . ' — ' . $incident->title)

@section('content')
<div class="d-flex justify-content-between align-items-start mb-4">
    <div>
        <div class="d-flex align-items-center gap-2 mb-1">
            <span class="badge bg-dark">{{ $incident->reference_code }}</span>
            <span class="badge {{ $incident->status->badgeClass() }}">{{ $incident->status->label() }}</span>
            <span class="badge {{ $incident->priority_level->badgeClass() }}">Priority: {{ $incident->priority_level->label() }}</span>
        </div>
        <h3 class="fw-bold mb-0">{{ $incident->title }}</h3>
        <p class="text-muted mb-0">{{ $incident->category?->name }} @if($incident->subcategory) / {{ $incident->subcategory }} @endif &bull; {{ $incident->ward?->name }}</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('citizen.incidents.index') }}" class="btn btn-outline-secondary btn-sm">My Incidents</a>
        @can('withdraw', $incident)
            <form method="POST" action="{{ route('citizen.incidents.withdraw', $incident) }}" onsubmit="return confirm('Withdraw this incident report?');">
                @csrf
                <button type="submit" class="btn btn-outline-danger btn-sm">Withdraw Report</button>
            </form>
        @endcan
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card p-4 mb-4">
            <h5 class="fw-bold mb-3">Report Details</h5>
            <p>{{ $incident->description }}</p>
            <div class="row g-2 small text-muted">
                <div class="col-md-4"><strong>Coordinates:</strong> <code>{{ $incident->latitude }}, {{ $incident->longitude }}</code></div>
                <div class="col-md-4"><strong>Address:</strong> {{ $incident->address ?? 'N/A' }}</div>
                <div class="col-md-4"><strong>Department:</strong> {{ $incident->department?->name ?? 'Pending Assignment' }}</div>
                @if($incident->asset)
                    <div class="col-12"><strong>Related Asset:</strong> <code>{{ $incident->asset->asset_code }}</code> — {{ $incident->asset->name }}</div>
                @endif
            </div>
        </div>

        {{-- Evidence --}}
        <div class="card p-4 mb-4">
            <h5 class="fw-bold mb-3">Supporting Evidence ({{ $incident->evidence->count() }})</h5>
            @can('uploadEvidence', $incident)
                <form method="POST" action="{{ route('citizen.incidents.evidence.store', $incident) }}" enctype="multipart/form-data" class="d-flex gap-2 mb-3">
                    @csrf
                    <input type="file" name="evidence[]" class="form-control form-control-sm" multiple required>
                    <button type="submit" class="btn btn-primary btn-sm">Upload</button>
                </form>
            @endcan
            <div class="row g-2">
                @forelse($incident->evidence as $ev)
                    <div class="col-md-4">
                        <div class="border rounded p-2 small">
                            @if($ev->evidence_type === 'image')
                                <img src="{{ route('incidents.evidence.view', [$incident, $ev, 'thumb' => 1]) }}" class="img-fluid rounded mb-2" alt="Evidence">
                            @endif
                            <div class="fw-semibold text-truncate">{{ $ev->original_name }}</div>
                            <a href="{{ route('incidents.evidence.view', [$incident, $ev]) }}" target="_blank" class="btn btn-outline-secondary btn-sm mt-1 w-100">View File</a>
                        </div>
                    </div>
                @empty
                    <p class="text-muted small mb-0">No evidence uploaded.</p>
                @endforelse
            </div>
        </div>

        {{-- Public Comments / Clarification --}}
        <div class="card p-4 mb-4">
            <h5 class="fw-bold mb-3">Progress Updates & Clarifications</h5>
            <form method="POST" action="{{ route('citizen.incidents.comments.store', $incident) }}" class="mb-3">
                @csrf
                <div class="input-group input-group-sm">
                    <input type="text" name="body" class="form-control" placeholder="Provide clarification or follow-up comment..." required>
                    <button type="submit" class="btn btn-primary">Post</button>
                </div>
            </form>
            @forelse($publicComments as $comment)
                <div class="border-bottom py-2 small">
                    <strong>{{ $comment->author?->name }}</strong>
                    <span class="text-muted ms-2">{{ $comment->created_at->format('Y-m-d H:i') }}</span>
                    <div class="mt-1">{{ $comment->body }}</div>
                </div>
            @empty
                <p class="text-muted small mb-0">No public updates yet.</p>
            @endforelse
        </div>

        {{-- Feedback after resolution --}}
        @can('submitFeedback', $incident)
            <div class="card p-4">
                <h5 class="fw-bold mb-3">Resolution Verification & Feedback</h5>
                <form method="POST" action="{{ route('citizen.incidents.feedback.store', $incident) }}">
                    @csrf
                    <div class="row g-2">
                        <div class="col-md-6">
                            <label class="form-label small">Was the issue resolved satisfactorily? *</label>
                            <select name="is_resolved_satisfactorily" class="form-select form-select-sm" required>
                                <option value="1">Yes — Issue Resolved</option>
                                <option value="0">No — Reopen Incident</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small">Rating (1-5) *</label>
                            <select name="rating" class="form-select form-select-sm" required>
                                @for($i = 5; $i >= 1; $i--)
                                    <option value="{{ $i }}">{{ $i }} / 5</option>
                                @endfor
                            </select>
                        </div>
                        <div class="col-12">
                            <textarea name="comment" rows="2" class="form-control form-control-sm" placeholder="Optional feedback..."></textarea>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-success btn-sm mt-2">Submit Verification</button>
                </form>
            </div>
        @endcan
    </div>

    <div class="col-lg-4">
        <div class="card p-4">
            <h5 class="fw-bold mb-3">Accountability Timeline</h5>
            @foreach($incident->statusHistory as $hist)
                <div class="border-bottom py-2 small">
                    <div class="fw-semibold">{{ $hist->new_status->label() }}</div>
                    <div class="text-muted">{{ $hist->recorded_at->format('Y-m-d H:i') }}</div>
                    @if($hist->reason)<div>{{ $hist->reason }}</div>@endif
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
