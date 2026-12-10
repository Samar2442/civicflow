@extends('layouts.app')
@section('title', $municipality->name)

@section('content')
<div class="card p-4 mb-4">
    <h3 class="fw-bold mb-1">{{ $municipality->name }}</h3>
    <p class="text-muted mb-0">Code: <code>{{ $municipality->code }}</code> | Region: {{ $municipality->region ?? 'N/A' }}</p>
</div>

<div class="row g-4">
    <div class="col-md-6">
        <div class="card p-4">
            <h5 class="fw-bold mb-3">Wards</h5>
            <ul class="list-group list-group-flush">
                @forelse($municipality->wards as $ward)
                    <li class="list-group-item d-flex justify-content-between">
                        <span>{{ $ward->name }}</span>
                        <code>{{ $ward->code }}</code>
                    </li>
                @empty
                    <li class="list-group-item text-muted">No wards configured.</li>
                @endforelse
            </ul>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card p-4">
            <h5 class="fw-bold mb-3">Departments</h5>
            <ul class="list-group list-group-flush">
                @forelse($municipality->departments as $dept)
                    <li class="list-group-item d-flex justify-content-between">
                        <span>{{ $dept->name }}</span>
                        <code>{{ $dept->code }}</code>
                    </li>
                @empty
                    <li class="list-group-item text-muted">No departments configured.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection
