@extends('layouts.app')
@section('title', $inspection->reference_code)

@section('content')
<div class="d-flex justify-content-between align-items-start mb-4">
    <div>
        <span class="badge bg-dark">{{ $inspection->reference_code }}</span>
        <span class="badge {{ $inspection->status->badgeClass() }}">{{ $inspection->status->label() }}</span>
        <h3 class="fw-bold mt-1 mb-0">Inspection for {{ $inspection->incident->reference_code }}</h3>
        <p class="text-muted mb-0">Inspector: {{ $inspection->inspector?->name ?? 'Unassigned' }} &bull; {{ $inspection->ward?->name }}</p>
    </div>
    <div class="d-flex gap-2">
        @if($inspection->status === \App\Enums\InspectionStatus::APPROVED)
            @can('create', \App\Models\WorkOrder::class)
                <a href="{{ route('operations.work-orders.create', ['incident_id' => $inspection->incident_id]) }}" class="btn btn-primary btn-sm">Create Work Order</a>
            @endcan
        @endif
        <a href="{{ route('operations.inspections.index') }}" class="btn btn-outline-secondary btn-sm">Back</a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card p-4 mb-4">
            <h5 class="fw-bold mb-3">Field Findings</h5>
            @if($inspection->inspected_at)
                <p><strong>Observed Condition:</strong> {{ $inspection->observed_condition?->label() }} | <strong>Severity:</strong> {{ ucfirst($inspection->damage_severity ?? '') }}</p>
                <p><strong>Safety Assessment:</strong> {{ $inspection->safety_assessment }}</p>
                <p><strong>Description:</strong> {{ $inspection->description }}</p>
                <p><strong>Recommended Action:</strong> {{ $inspection->recommended_action }}</p>
            @else
                <p class="text-muted">Field findings have not been submitted yet.</p>
            @endif

            @can('submit', $inspection)
                @if($inspection->status->canTransitionTo(\App\Enums\InspectionStatus::AWAITING_REVIEW))
                    <hr>
                    <h6 class="fw-bold">Submit Field Findings</h6>
                    <form method="POST" action="{{ route('operations.inspections.submit', $inspection) }}" enctype="multipart/form-data">
                        @csrf
                        <div class="row g-2">
                            <div class="col-md-4">
                                <label class="form-label small">Observed Condition *</label>
                                <select name="observed_condition" class="form-select form-select-sm" required>
                                    @foreach($conditions as $c)
                                        <option value="{{ $c->value }}">{{ $c->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small">Damage Severity *</label>
                                <select name="damage_severity" class="form-select form-select-sm" required>
                                    <option value="low">Low</option>
                                    <option value="moderate">Moderate</option>
                                    <option value="high">High</option>
                                    <option value="critical">Critical</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small">Est. Repair Cost</label>
                                <input type="number" step="0.01" min="0" name="estimated_repair_cost" class="form-control form-control-sm">
                            </div>
                            <div class="col-12"><input type="text" name="safety_assessment" class="form-control form-control-sm" placeholder="Safety assessment *" required></div>
                            <div class="col-12"><textarea name="description" rows="2" class="form-control form-control-sm" placeholder="Detailed findings *" required></textarea></div>
                            <div class="col-12"><input type="text" name="recommended_action" class="form-control form-control-sm" placeholder="Recommended corrective action *" required></div>
                            <div class="col-12"><input type="file" name="evidence[]" class="form-control form-control-sm" multiple></div>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm mt-2">Submit for Review</button>
                    </form>
                @endif
            @endcan
        </div>
    </div>

    <div class="col-lg-4">
        @can('review', $inspection)
            @if($inspection->status === \App\Enums\InspectionStatus::AWAITING_REVIEW)
                <div class="card p-4 mb-4">
                    <h5 class="fw-bold mb-3">Department Review</h5>
                    <form method="POST" action="{{ route('operations.inspections.review', $inspection) }}">
                        @csrf
                        <select name="decision" class="form-select form-select-sm mb-2" required>
                            <option value="approved">Approve Inspection</option>
                            <option value="reinspection_required">Require Reinspection</option>
                            <option value="rejected">Reject</option>
                        </select>
                        <textarea name="review_notes" rows="2" class="form-control form-control-sm mb-2" placeholder="Review notes..."></textarea>
                        <button type="submit" class="btn btn-success btn-sm w-100">Submit Review</button>
                    </form>
                </div>
            @endif
        @endcan

        <div class="card p-4">
            <h5 class="fw-bold mb-3">Inspection History</h5>
            @foreach($inspection->statusHistory as $h)
                <div class="border-bottom py-2 small">
                    <strong>{{ $h->new_status->label() }}</strong>
                    <div class="text-muted">{{ $h->recorded_at->format('Y-m-d H:i') }} &bull; {{ $h->actor?->name }}</div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
