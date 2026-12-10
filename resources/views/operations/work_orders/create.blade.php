@extends('layouts.app')
@section('title', 'Create Work Order')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="fw-bold mb-0">Create Work Order</h3>
    <a href="{{ route('operations.work-orders.index') }}" class="btn btn-outline-secondary btn-sm">Back</a>
</div>

<div class="card p-4">
    <form method="POST" action="{{ route('operations.work-orders.store') }}">
        @csrf
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Incident *</label>
                <select name="incident_id" class="form-select" required>
                    @foreach($incidents as $inc)
                        <option value="{{ $inc->id }}" @selected($selectedIncidentId == $inc->id)>{{ $inc->reference_code }} — {{ $inc->title }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Department *</label>
                <select name="department_id" class="form-select" required>
                    @foreach($departments as $dept)
                        <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6"><label class="form-label">Title *</label><input type="text" name="title" class="form-control" required></div>
            <div class="col-md-3">
                <label class="form-label">Priority *</label>
                <select name="priority" class="form-select" required>
                    @foreach($priorities as $p)
                        <option value="{{ $p->value }}">{{ $p->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3"><label class="form-label">Estimated Cost *</label><input type="number" step="0.01" min="0" name="estimated_cost" class="form-control" required></div>
            <div class="col-12"><label class="form-label">Description *</label><textarea name="description" rows="3" class="form-control" required></textarea></div>
            <div class="col-md-6"><label class="form-label">Planned Start</label><input type="date" name="planned_start_date" class="form-control"></div>
            <div class="col-md-6"><label class="form-label">Expected Completion</label><input type="date" name="expected_completion_date" class="form-control"></div>
            <div class="col-12">
                <div class="form-check">
                    <input type="checkbox" name="submit_for_approval" value="1" id="submit_for_approval" class="form-check-input" checked>
                    <label for="submit_for_approval" class="form-check-label">Submit immediately for approval</label>
                </div>
            </div>
        </div>
        <button type="submit" class="btn btn-primary mt-3">Create Work Order</button>
    </form>
</div>
@endsection
