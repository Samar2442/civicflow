@extends('layouts.app')
@section('title', 'Department Head Workspace')

@section('content')
<div class="card p-4">
    <h3 class="fw-bold mb-2">Department Head Workspace</h3>
    <p class="text-muted mb-3">
        Department: <strong>{{ $department?->name ?? 'Unassigned' }}</strong>
        @if($department?->municipality)
            ({{ $department->municipality->name }})
        @endif
    </p>
    <div class="alert alert-info mb-0">
        Incident assignment, work order dispatch, and departmental budget controls will appear here in Phases 4–6.
    </div>
</div>
@endsection
