@extends('layouts.app')
@section('title', $incident->reference_code . ' — Staff Review')

@section('content')
<div class="d-flex justify-content-between align-items-start mb-4">
    <div>
        <div class="d-flex align-items-center gap-2 mb-1">
            <span class="badge bg-dark">{{ $incident->reference_code }}</span>
            <span class="badge {{ $incident->status->badgeClass() }}">{{ $incident->status->label() }}</span>
            <span class="badge {{ $incident->priority_level->badgeClass() }}">Priority: {{ $incident->priority_level->label() }}</span>
        </div>
        <h3 class="fw-bold mb-0">{{ $incident->title }}</h3>
        <p class="text-muted mb-0">Reporter: {{ $incident->reporter?->name }} &bull; {{ $incident->category?->name }} &bull; {{ $incident->ward?->name }}</p>
    </div>
    <a href="{{ route('staff.incidents.index') }}" class="btn btn-outline-secondary btn-sm">Back to Queue</a>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card p-4 mb-4">
            <h5 class="fw-bold mb-3">Incident Details</h5>
            <p>{{ $incident->description }}</p>
            <div class="row g-2 small text-muted">
                <div class="col-md-4"><strong>Coordinates:</strong> <code>{{ $incident->latitude }}, {{ $incident->longitude }}</code></div>
                <div class="col-md-4"><strong>Address:</strong> {{ $incident->address ?? 'N/A' }}</div>
                <div class="col-md-4"><strong>Department:</strong> {{ $incident->department?->name ?? 'Unassigned' }}</div>
                @if($incident->asset)
                    <div class="col-12"><strong>Linked Asset:</strong> <a href="{{ route('assets.show', $incident->asset) }}"><code>{{ $incident->asset->asset_code }}</code> — {{ $incident->asset->name }}</a></div>
                @endif
            </div>
        </div>

        {{-- Evidence --}}
        <div class="card p-4 mb-4">
            <h5 class="fw-bold mb-3">Evidence Vault ({{ $incident->evidence->count() }})</h5>
            <div class="row g-2">
                @forelse($incident->evidence as $ev)
                    <div class="col-md-4">
                        <div class="border rounded p-2 small">
                            @if($ev->evidence_type === 'image')
                                <img src="{{ route('incidents.evidence.view', [$incident, $ev, 'thumb' => 1]) }}" class="img-fluid rounded mb-2" alt="Evidence">
                            @endif
                            <div class="fw-semibold text-truncate">{{ $ev->original_name }}</div>
                            <div class="d-flex gap-1 mt-1">
                                <a href="{{ route('incidents.evidence.view', [$incident, $ev]) }}" target="_blank" class="btn btn-outline-secondary btn-sm w-100">View</a>
                                @can('deleteEvidence', $incident)
                                    <form method="POST" action="{{ route('incidents.evidence.destroy', [$incident, $ev]) }}" onsubmit="return confirm('Archive this evidence?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Del</button>
                                    </form>
                                @endcan
                            </div>
                        </div>
                    </div>
                @empty
                    <p class="text-muted small mb-0">No evidence files attached.</p>
                @endforelse
            </div>
        </div>

        {{-- Comments & Internal Notes --}}
        <div class="card p-4">
            <h5 class="fw-bold mb-3">Communication & Internal Notes</h5>
            <form method="POST" action="{{ route('staff.incidents.comments.store', $incident) }}" class="mb-3 border rounded p-3 bg-light">
                @csrf
                <div class="mb-2">
                    <textarea name="body" rows="2" class="form-control form-control-sm" placeholder="Write a public update or internal staff note..." required></textarea>
                </div>
                <div class="d-flex justify-content-between align-items-center">
                    @can('addInternalNote', $incident)
                        <div class="form-check">
                            <input type="checkbox" name="is_internal" value="1" id="is_internal" class="form-check-input">
                            <label for="is_internal" class="form-check-label small">Internal staff note (hidden from citizens)</label>
                        </div>
                    @endcan
                    <button type="submit" class="btn btn-primary btn-sm">Post</button>
                </div>
            </form>

            @forelse($comments as $comment)
                <div class="border-bottom py-2 small">
                    <div class="d-flex justify-content-between">
                        <strong>{{ $comment->author?->name }}</strong>
                        @if($comment->is_internal)
                            <span class="badge bg-warning text-dark">Internal Only</span>
                        @else
                            <span class="badge bg-light text-dark border">Public</span>
                        @endif
                    </div>
                    <div class="mt-1">{{ $comment->body }}</div>
                </div>
            @empty
                <p class="text-muted small mb-0">No comments yet.</p>
            @endforelse
        </div>
    </div>

    <div class="col-lg-4">
        {{-- Lifecycle Transition --}}
        @can('validate', $incident)
            @if(count($incident->status->allowedTransitions()) > 0)
                <div class="card p-4 mb-4">
                    <h5 class="fw-bold mb-3">Workflow Transition</h5>
                    <form method="POST" action="{{ route('staff.incidents.transition', $incident) }}">
                        @csrf
                        <div class="mb-2">
                            <label class="form-label small">Next Status *</label>
                            <select name="status" class="form-select form-select-sm" required>
                                @foreach($incident->status->allowedTransitions() as $next)
                                    <option value="{{ $next->value }}">{{ $next->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-2">
                            <input type="text" name="reason" class="form-control form-control-sm" placeholder="Reason (required for rejection)">
                        </div>
                        <div class="mb-2">
                            <textarea name="notes" rows="2" class="form-control form-control-sm" placeholder="Additional notes..."></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm w-100">Apply Transition</button>
                    </form>
                </div>
            @endif
        @endcan

        {{-- Department Assignment --}}
        @can('assign', $incident)
            <div class="card p-4 mb-4">
                <h5 class="fw-bold mb-3">Department Assignment</h5>
                <form method="POST" action="{{ route('staff.incidents.assign', $incident) }}">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label small">Department *</label>
                        <select name="department_id" class="form-select form-select-sm" required>
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}" @selected($incident->department_id === $dept->id)>{{ $dept->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Assign Officer (Optional)</label>
                        <select name="assigned_to" class="form-select form-select-sm">
                            <option value="">Department Queue</option>
                            @foreach($staffMembers as $staff)
                                <option value="{{ $staff->id }}">{{ $staff->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2">
                        <input type="text" name="notes" class="form-control form-control-sm" placeholder="Assignment notes">
                    </div>
                    <button type="submit" class="btn btn-outline-primary btn-sm w-100">Assign Department</button>
                </form>
            </div>
        @endcan

        {{-- Unified Operational Accountability Timeline --}}
        <div class="card p-4">
            <h5 class="fw-bold mb-3">Operational Accountability Timeline</h5>
            @forelse($timeline as $event)
                <div class="border-bottom py-2 small">
                    <div class="d-flex justify-content-between">
                        <span class="badge bg-light text-dark border">{{ $event['stage'] }}</span>
                        <span class="text-muted">{{ $event['timestamp']?->format('Y-m-d H:i') }}</span>
                    </div>
                    <div class="fw-semibold mt-1">{{ $event['title'] }}</div>
                    <div class="text-muted">{{ $event['actor'] }} @if($event['details']) &bull; {{ $event['details'] }} @endif</div>
                </div>
            @empty
                <p class="text-muted small mb-0">No events recorded.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
