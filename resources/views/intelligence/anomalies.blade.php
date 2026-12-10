@extends('layouts.app')

@section('title', 'Anomaly & Risk Indicators')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Operational & Financial Anomaly Detection</h1>
        <p class="text-secondary mb-0">Rule-based risk indicators for auditor investigation. Flags are investigative indicators, never automated fraud accusations.</p>
    </div>
    <form method="POST" action="{{ route('intelligence.anomalies.scan') }}">
        @csrf
        <button type="submit" class="btn btn-primary btn-sm">
            <i class="bi bi-radar me-1"></i> Run Anomaly Scan
        </button>
    </form>
</div>

@if($flags->isEmpty())
    <div class="cf-card p-5 text-center text-secondary">
        <i class="bi bi-shield-check fs-1 d-block mb-2 text-success"></i>
        No open anomaly risk indicators detected.
    </div>
@else
    <div class="cf-card p-4">
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Reference & Type</th>
                        <th>Severity / Score</th>
                        <th>Description</th>
                        <th>Status</th>
                        <th>Auditor Review</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($flags as $flag)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $flag->reference_code }}</div>
                                <div class="small text-secondary text-capitalize">{{ str_replace('_', ' ', $flag->anomaly_type) }}</div>
                            </td>
                            <td>
                                <span class="badge bg-warning-subtle text-warning text-uppercase">{{ $flag->severity }}</span>
                                <div class="small text-secondary mt-1">Risk: {{ number_format((float) $flag->risk_score, 1) }}</div>
                            </td>
                            <td class="small">{{ $flag->description }}</td>
                            <td>
                                <span class="badge bg-light text-dark border text-uppercase">{{ str_replace('_', ' ', $flag->review_status) }}</span>
                            </td>
                            <td>
                                @if(auth()->user()->hasPermission('anomaly.review'))
                                    <form method="POST" action="{{ route('intelligence.anomalies.review', $flag) }}" class="d-flex flex-wrap gap-1">
                                        @csrf
                                        <select name="review_status" class="form-select form-select-sm" style="width:auto">
                                            <option value="under_review">Under Review</option>
                                            <option value="confirmed_risk">Confirmed Risk</option>
                                            <option value="dismissed">Dismissed</option>
                                            <option value="resolved">Resolved</option>
                                        </select>
                                        <input type="text" name="resolution_notes" class="form-control form-control-sm" placeholder="Auditor notes..." required minlength="5" style="width:160px">
                                        <button type="submit" class="btn btn-sm btn-outline-primary">Save</button>
                                    </form>
                                @else
                                    <span class="small text-secondary">{{ $flag->assignedAuditor?->name ?? 'Pending Auditor' }}</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $flags->links() }}</div>
    </div>
@endif
@endsection
