@extends('layouts.app')
@section('title', 'Municipal Incident Queue')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-0">Municipal Incident Management</h3>
        <p class="text-muted mb-0">Triage, validate, assign, and track citizen infrastructure reports</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('staff.incidents.map') }}" class="btn btn-outline-primary btn-sm">Incident Map</a>
        <a href="{{ route('staff.incidents.history') }}" class="btn btn-outline-secondary btn-sm">History Log</a>
    </div>
</div>

<div class="card p-3 mb-4">
    <form method="GET" action="{{ route('staff.incidents.index') }}" class="row g-2 align-items-end">
        <div class="col-md-2">
            <label class="form-label small text-muted mb-1">Search</label>
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Ref, title, address...">
        </div>
        <div class="col-md-2">
            <label class="form-label small text-muted mb-1">Category</label>
            <select name="category_id" class="form-select form-select-sm">
                <option value="">All</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" @selected(request('category_id') == $cat->id)>{{ $cat->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small text-muted mb-1">Ward</label>
            <select name="ward_id" class="form-select form-select-sm">
                <option value="">All</option>
                @foreach($wards as $ward)
                    <option value="{{ $ward->id }}" @selected(request('ward_id') == $ward->id)>{{ $ward->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small text-muted mb-1">Status</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">All</option>
                @foreach($statuses as $st)
                    <option value="{{ $st->value }}" @selected(request('status') == $st->value)>{{ $st->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small text-muted mb-1">Priority</label>
            <select name="priority_level" class="form-select form-select-sm">
                <option value="">All</option>
                @foreach($priorities as $pr)
                    <option value="{{ $pr->value }}" @selected(request('priority_level') == $pr->value)>{{ $pr->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-primary btn-sm w-100">Filter</button>
            <a href="{{ route('staff.incidents.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="card p-3">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Reference</th>
                    <th>Title</th>
                    <th>Category</th>
                    <th>Ward</th>
                    <th>Department</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($incidents as $incident)
                    <tr>
                        <td><code>{{ $incident->reference_code }}</code></td>
                        <td>
                            <a href="{{ route('staff.incidents.show', $incident) }}" class="fw-semibold text-decoration-none">{{ $incident->title }}</a>
                            <div class="small text-muted">By {{ $incident->reporter?->name }}</div>
                        </td>
                        <td>{{ $incident->category?->name }}</td>
                        <td>{{ $incident->ward?->name }}</td>
                        <td>{{ $incident->department?->name ?? '-' }}</td>
                        <td><span class="badge {{ $incident->priority_level->badgeClass() }}">{{ $incident->priority_level->label() }}</span></td>
                        <td><span class="badge {{ $incident->status->badgeClass() }}">{{ $incident->status->label() }}</span></td>
                        <td class="text-end">
                            <a href="{{ route('staff.incidents.show', $incident) }}" class="btn btn-sm btn-outline-primary">Manage</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">No incidents found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $incidents->links() }}</div>
</div>
@endsection
