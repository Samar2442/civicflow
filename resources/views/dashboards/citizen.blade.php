@extends('layouts.app')
@section('title', 'Citizen Portal')

@section('content')
<div class="card p-4">
    <h3 class="fw-bold mb-2">Citizen Infrastructure Portal</h3>
    <p class="text-muted mb-3">Municipality: <strong>{{ $user->municipality?->name ?? 'N/A' }}</strong></p>
    <div class="alert alert-info mb-0">
        Submit infrastructure reports, track resolution timelines, and verify completed repairs in Phase 3+.
    </div>
</div>
@endsection
