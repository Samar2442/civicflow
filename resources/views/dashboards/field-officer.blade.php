@extends('layouts.app')
@section('title', 'Field Officer Workspace')

@section('content')
<div class="card p-4">
    <h3 class="fw-bold mb-2">Field Officer Operations</h3>
    <p class="text-muted mb-3">
        Municipality: <strong>{{ $user->municipality?->name ?? 'N/A' }}</strong> |
        Department: <strong>{{ $user->department?->name ?? 'General' }}</strong>
    </p>
    <div class="alert alert-info mb-0">
        Field inspection queue, contractor work verification, and offline-first PWA sync will appear here in Phases 5 & 7.
    </div>
</div>
@endsection
