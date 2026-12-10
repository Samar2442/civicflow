@extends('layouts.app')

@section('title', 'Public Emergency Alerts')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Public Emergency Alerts</h1>
        <p class="text-secondary mb-0">Official municipal safety advisories, infrastructure hazards, and active emergency instructions.</p>
    </div>
    @if(auth()->user()?->hasPermission('alert.publish'))
        <a href="{{ route('alerts.manage') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-broadcast me-1"></i> Manage Alerts
        </a>
    @endif
</div>

<form method="GET" class="cf-card p-3 mb-4">
    <div class="row g-2 align-items-end">
        <div class="col-md-4">
            <label for="severity" class="form-label small fw-semibold">Severity</label>
            <select name="severity" id="severity" class="form-select form-select-sm">
                <option value="">All Severities</option>
                @foreach(['advisory', 'warning', 'critical', 'emergency'] as $sev)
                    <option value="{{ $sev }}" @selected(request('severity') === $sev)>{{ ucfirst($sev) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4">
            <label for="status" class="form-label small fw-semibold">Status</label>
            <select name="status" id="status" class="form-select form-select-sm">
                <option value="">Active & Acknowledged</option>
                @foreach(['active', 'acknowledged', 'resolved', 'withdrawn'] as $st)
                    <option value="{{ $st }}" @selected(request('status') === $st)>{{ ucfirst($st) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4">
            <button type="submit" class="btn btn-primary btn-sm">Filter Alerts</button>
            <a href="{{ route('alerts.public') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>
    </div>
</form>

@if($alerts->isEmpty())
    <div class="cf-card p-5 text-center text-secondary">
        <i class="bi bi-shield-check fs-1 d-block mb-2 text-success"></i>
        No active emergency alerts match your filter criteria.
    </div>
@else
    <div class="row g-4">
        @foreach($alerts as $alert)
            @php
                $badgeClass = match($alert->severity) {
                    'emergency', 'critical' => 'bg-danger-subtle text-danger border-danger-subtle',
                    'warning' => 'bg-warning-subtle text-warning border-warning-subtle',
                    default => 'bg-info-subtle text-info border-info-subtle',
                };
            @endphp
            <div class="col-md-6">
                <div class="cf-card p-4 h-100">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                        <span class="badge border {{ $badgeClass }} text-uppercase">{{ $alert->severity }}</span>
                        <span class="small text-secondary">{{ $alert->reference_code }}</span>
                    </div>
                    <h2 class="h5 fw-bold mb-2">{{ $alert->title }}</h2>
                    <p class="text-secondary small mb-3">{{ $alert->instructions }}</p>
                    <div class="small text-secondary border-top pt-2 d-flex flex-wrap justify-content-between gap-2">
                        <span>
                            <i class="bi bi-geo-alt me-1"></i>
                            {{ $alert->municipality?->name }} {{ $alert->ward ? '· ' . $alert->ward->name : '· All Wards' }}
                        </span>
                        <span>Published {{ $alert->published_at?->diffForHumans() }}</span>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="mt-4">
        {{ $alerts->links() }}
    </div>
@endif
@endsection
