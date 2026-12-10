@extends('layouts.app')
@section('title', 'SLA Policies')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="fw-bold mb-0">SLA Policy Configuration</h3>
    <a href="{{ route('sla.dashboard') }}" class="btn btn-outline-secondary btn-sm">SLA Dashboard</a>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card p-3">
            <table class="table table-sm align-middle">
                <thead><tr><th>Priority</th><th>Scope</th><th>Response (min)</th><th>Resolution (min)</th><th>Working Hours</th><th>Timezone</th></tr></thead>
                <tbody>
                    @foreach($policies as $p)
                        <tr>
                            <td><span class="badge {{ $p->priority_level->badgeClass() }}">{{ $p->priority_level->label() }}</span></td>
                            <td>{{ $p->municipality_id ? 'Municipality' : 'Platform Default' }}</td>
                            <td>{{ $p->response_minutes }}</td>
                            <td>{{ $p->resolution_minutes }}</td>
                            <td>{{ $p->working_hours_only ? 'Yes' : '24/7' }}</td>
                            <td>{{ $p->timezone }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    @if(auth()->user()->isSuperAdmin() || auth()->user()->hasPermission('sla.configure'))
        <div class="col-lg-4">
            <div class="card p-4">
                <h5 class="fw-bold mb-3">Add SLA Policy</h5>
                <form method="POST" action="{{ route('sla.policies.store') }}">
                    @csrf
                    <select name="priority_level" class="form-select form-select-sm mb-2" required>
                        @foreach($priorities as $pr)<option value="{{ $pr->value }}">{{ $pr->label() }}</option>@endforeach
                    </select>
                    <input type="number" name="response_minutes" class="form-control form-control-sm mb-2" placeholder="Response minutes *" required>
                    <input type="number" name="resolution_minutes" class="form-control form-control-sm mb-2" placeholder="Resolution minutes *" required>
                    <input type="text" name="timezone" value="UTC" class="form-control form-control-sm mb-2" required>
                    <div class="form-check mb-3">
                        <input type="checkbox" name="working_hours_only" value="1" id="wh" class="form-check-input">
                        <label for="wh" class="form-check-label small">Working hours & holidays only</label>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm w-100">Save Policy</button>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection
