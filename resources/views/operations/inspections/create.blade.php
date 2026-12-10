@extends('layouts.app')
@section('title', 'Schedule Inspection')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="fw-bold mb-0">Schedule Field Inspection</h3>
    <a href="{{ route('operations.inspections.index') }}" class="btn btn-outline-secondary btn-sm">Back</a>
</div>

<div class="card p-4">
    <form method="POST" action="{{ route('operations.inspections.store') }}">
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
                <label class="form-label">Department</label>
                <select name="department_id" class="form-select">
                    <option value="">Use Incident Department</option>
                    @foreach($departments as $dept)
                        <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Assign Field Officer</label>
                <select name="inspector_id" class="form-select">
                    <option value="">Unassigned</option>
                    @foreach($officers as $off)
                        <option value="{{ $off->id }}">{{ $off->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Scheduled Date & Time</label>
                <input type="datetime-local" name="scheduled_at" value="{{ now()->format('Y-m-d\TH:i') }}" class="form-control">
            </div>
            <div class="col-12">
                <label class="form-label">Instructions / Notes</label>
                <textarea name="description" rows="3" class="form-control"></textarea>
            </div>
        </div>
        <button type="submit" class="btn btn-primary mt-3">Schedule Inspection</button>
    </form>
</div>
@endsection
