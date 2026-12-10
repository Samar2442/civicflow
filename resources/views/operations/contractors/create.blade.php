@extends('layouts.app')
@section('title', 'Register Contractor')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="fw-bold mb-0">Register Contractor</h3>
    <a href="{{ route('operations.contractors.index') }}" class="btn btn-outline-secondary btn-sm">Back</a>
</div>

<div class="card p-4">
    <form method="POST" action="{{ route('operations.contractors.store') }}">
        @csrf
        <div class="row g-3">
            @if(auth()->user()->isSuperAdmin())
                <div class="col-md-6">
                    <label class="form-label">Municipality *</label>
                    <select name="municipality_id" class="form-select" required>
                        @foreach($municipalities as $m)
                            <option value="{{ $m->id }}">{{ $m->name }}</option>
                        @endforeach
                    </select>
                </div>
            @else
                <input type="hidden" name="municipality_id" value="{{ auth()->user()->municipality_id }}">
            @endif
            <div class="col-md-6">
                <label class="form-label">Linked Portal User Account (Optional)</label>
                <select name="user_id" class="form-select">
                    <option value="">None</option>
                    @foreach($contractorUsers as $u)
                        <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->email }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6"><label class="form-label">Business Name *</label><input type="text" name="business_name" class="form-control" required></div>
            <div class="col-md-6"><label class="form-label">Registration Number *</label><input type="text" name="registration_number" class="form-control" required></div>
            <div class="col-md-4"><label class="form-label">Contact Person *</label><input type="text" name="contact_person" class="form-control" required></div>
            <div class="col-md-4"><label class="form-label">Email *</label><input type="email" name="email" class="form-control" required></div>
            <div class="col-md-4"><label class="form-label">Phone *</label><input type="text" name="phone" class="form-control" required></div>
            <div class="col-md-6"><label class="form-label">Contract Start</label><input type="date" name="contract_start_date" class="form-control"></div>
            <div class="col-md-6"><label class="form-label">Contract Expiry</label><input type="date" name="contract_expiry_date" class="form-control"></div>
        </div>
        <button type="submit" class="btn btn-primary mt-3">Register Contractor</button>
    </form>
</div>
@endsection
