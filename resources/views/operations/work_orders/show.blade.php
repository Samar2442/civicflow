@extends('layouts.app')
@section('title', $workOrder->reference_code)

@section('content')
<div class="d-flex justify-content-between align-items-start mb-4">
    <div>
        <span class="badge bg-dark">{{ $workOrder->reference_code }}</span>
        <span class="badge {{ $workOrder->status->badgeClass() }}">{{ $workOrder->status->label() }}</span>
        <h3 class="fw-bold mt-1 mb-0">{{ $workOrder->title }}</h3>
        <p class="text-muted mb-0">Incident: {{ $workOrder->incident->reference_code }} &bull; Dept: {{ $workOrder->department?->name }}</p>
    </div>
    <a href="{{ route('operations.work-orders.index') }}" class="btn btn-outline-secondary btn-sm">Back</a>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card p-4 mb-4">
            <h5 class="fw-bold mb-2">Work Order Scope & Financials</h5>
            <p>{{ $workOrder->description }}</p>
            <div class="row g-2 small text-muted">
                <div class="col-md-4"><strong>Estimated:</strong> ${{ number_format($workOrder->estimated_cost_cents / 100, 2) }}</div>
                <div class="col-md-4"><strong>Approved:</strong> {{ $workOrder->approved_cost_cents !== null ? '$' . number_format($workOrder->approved_cost_cents / 100, 2) : 'Pending' }}</div>
                <div class="col-md-4"><strong>Actual:</strong> {{ $workOrder->actual_cost_cents !== null ? '$' . number_format($workOrder->actual_cost_cents / 100, 2) : '-' }}</div>
                <div class="col-md-6"><strong>Contractor:</strong> {{ $workOrder->contractor?->business_name ?? 'Unassigned' }}</div>
                <div class="col-md-6"><strong>Rework Count:</strong> {{ $workOrder->rework_count }}</div>
            </div>
        </div>

        {{-- Contractor Actions --}}
        @can('contractorAct', $workOrder)
            <div class="card p-4 mb-4">
                <h5 class="fw-bold mb-3">Contractor Execution</h5>
                @if($workOrder->status === \App\Enums\WorkOrderStatus::ASSIGNED)
                    <div class="d-flex gap-2">
                        <form method="POST" action="{{ route('operations.work-orders.respond', $workOrder) }}">
                            @csrf
                            <input type="hidden" name="accept" value="1">
                            <button type="submit" class="btn btn-success btn-sm">Accept Assignment</button>
                        </form>
                        <form method="POST" action="{{ route('operations.work-orders.respond', $workOrder) }}" class="d-flex gap-1">
                            @csrf
                            <input type="hidden" name="accept" value="0">
                            <input type="text" name="reason" class="form-control form-control-sm" placeholder="Decline reason...">
                            <button type="submit" class="btn btn-outline-danger btn-sm">Decline</button>
                        </form>
                    </div>
                @elseif($workOrder->status === \App\Enums\WorkOrderStatus::ACCEPTED_BY_CONTRACTOR)
                    <form method="POST" action="{{ route('operations.work-orders.start', $workOrder) }}">
                        @csrf
                        <button type="submit" class="btn btn-primary btn-sm">Start Work</button>
                    </form>
                @elseif(in_array($workOrder->status, [\App\Enums\WorkOrderStatus::IN_PROGRESS, \App\Enums\WorkOrderStatus::REWORK_REQUIRED]))
                    <form method="POST" action="{{ route('operations.work-orders.evidence', $workOrder) }}" enctype="multipart/form-data" class="border rounded p-2 mb-3 bg-light">
                        @csrf
                        <div class="row g-2">
                            <div class="col-md-3">
                                <select name="stage" class="form-select form-select-sm" required>
                                    <option value="before">Before Photo</option>
                                    <option value="during">During Photo</option>
                                    <option value="after">After Photo</option>
                                    <option value="invoice">Invoice</option>
                                </select>
                            </div>
                            <div class="col-md-4"><input type="text" name="title" class="form-control form-control-sm" placeholder="Evidence title *" required></div>
                            <div class="col-md-3"><input type="file" name="file" class="form-control form-control-sm" required></div>
                            <div class="col-md-2"><button type="submit" class="btn btn-outline-primary btn-sm w-100">Upload</button></div>
                        </div>
                    </form>
                    <form method="POST" action="{{ route('operations.work-orders.submit', $workOrder) }}">
                        @csrf
                        <div class="mb-2"><textarea name="completion_notes" rows="2" class="form-control form-control-sm" placeholder="Completion notes *" required></textarea></div>
                        <div class="mb-2"><input type="number" step="0.01" min="0" name="actual_cost" class="form-control form-control-sm" placeholder="Actual cost"></div>
                        <div class="form-check mb-2">
                            <input type="checkbox" name="contractor_declaration" value="1" id="decl" class="form-check-input" required>
                            <label for="decl" class="form-check-label small">I declare all work was completed to municipal standards.</label>
                        </div>
                        <button type="submit" class="btn btn-success btn-sm">Submit Work for Verification</button>
                    </form>
                @endif
            </div>
        @endcan
    </div>

    <div class="col-lg-4">
        @can('approve', $workOrder)
            @if($workOrder->status === \App\Enums\WorkOrderStatus::PENDING_APPROVAL)
                <div class="card p-4 mb-4">
                    <h5 class="fw-bold mb-3">Approval Decision</h5>
                    <form method="POST" action="{{ route('operations.work-orders.approve', $workOrder) }}">
                        @csrf
                        <select name="decision" class="form-select form-select-sm mb-2" required>
                            <option value="approved">Approve Work Order</option>
                            <option value="rejected">Reject Work Order</option>
                        </select>
                        <input type="number" step="0.01" name="approved_amount" value="{{ $workOrder->estimated_cost_cents / 100 }}" class="form-control form-control-sm mb-2">
                        <textarea name="notes" rows="2" class="form-control form-control-sm mb-2" placeholder="Approval notes..."></textarea>
                        <button type="submit" class="btn btn-success btn-sm w-100">Submit Decision</button>
                    </form>
                </div>
            @endif
        @endcan

        @can('assign', $workOrder)
            @if($workOrder->status === \App\Enums\WorkOrderStatus::AWAITING_ASSIGNMENT)
                <div class="card p-4 mb-4">
                    <h5 class="fw-bold mb-3">Assign Verified Contractor</h5>
                    <form method="POST" action="{{ route('operations.work-orders.assign', $workOrder) }}">
                        @csrf
                        <select name="contractor_id" class="form-select form-select-sm mb-2" required>
                            @foreach($verifiedContractors as $c)
                                <option value="{{ $c->id }}">{{ $c->business_name }} ({{ $c->reference_code }})</option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn btn-primary btn-sm w-100">Assign Contractor</button>
                    </form>
                </div>
            @endif
        @endcan

        @can('verify', $workOrder)
            @if(in_array($workOrder->status, [\App\Enums\WorkOrderStatus::WORK_SUBMITTED, \App\Enums\WorkOrderStatus::UNDER_VERIFICATION]))
                <div class="card p-4 mb-4">
                    <h5 class="fw-bold mb-3">Field Officer Verification</h5>
                    <form method="POST" action="{{ route('operations.work-orders.verify', $workOrder) }}">
                        @csrf
                        <select name="approved" class="form-select form-select-sm mb-2" required>
                            <option value="1">Approve & Mark Completed</option>
                            <option value="0">Reject & Request Rework</option>
                        </select>
                        <textarea name="verification_notes" rows="2" class="form-control form-control-sm mb-2" placeholder="Verification findings *" required></textarea>
                        <button type="submit" class="btn btn-success btn-sm w-100">Submit Verification</button>
                    </form>
                </div>
            @endif
        @endcan

        <div class="card p-4">
            <h5 class="fw-bold mb-3">Work Order History</h5>
            @foreach($workOrder->statusHistory as $h)
                <div class="border-bottom py-2 small">
                    <strong>{{ $h->new_status->label() }}</strong>
                    <div class="text-muted">{{ $h->recorded_at->format('Y-m-d H:i') }} &bull; {{ $h->actor?->name }}</div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
