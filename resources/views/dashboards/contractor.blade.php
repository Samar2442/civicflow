@extends('layouts.app')
@section('title', 'Contractor Portal')

@section('content')
<div class="card p-4">
    <h3 class="fw-bold mb-2">Contractor Work Order Portal</h3>
    <p class="text-muted mb-3">Municipality: <strong>{{ $user->municipality?->name ?? 'N/A' }}</strong></p>
    <div class="alert alert-info mb-0">
        Assigned work orders, before/after repair evidence uploads, and performance scorecards will appear here in Phase 5.
    </div>
</div>
@endsection
