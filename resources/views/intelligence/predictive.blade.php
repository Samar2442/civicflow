@extends('layouts.app')

@section('title', 'Predictive Failure Intelligence')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Predictive Infrastructure Failure Analysis</h1>
        <p class="text-secondary mb-0">Explainable statistical recurrence indicators computed from real incident, inspection, and maintenance history.</p>
    </div>
    <form method="POST" action="{{ route('intelligence.predictive.run') }}">
        @csrf
        <button type="submit" class="btn btn-primary btn-sm">
            <i class="bi bi-cpu me-1"></i> Recalculate Asset Predictions
        </button>
    </form>
</div>

@if($predictions->isEmpty())
    <div class="cf-card p-5 text-center text-secondary">
        <i class="bi bi-activity fs-1 d-block mb-2"></i>
        No predictive evaluations have been run yet. Click <strong>Recalculate Asset Predictions</strong> to analyze registered assets.
    </div>
@else
    <div class="cf-card p-4">
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Asset</th>
                        <th>Recurrence Score</th>
                        <th>Priority</th>
                        <th>Trend</th>
                        <th>Confidence / Data Sufficiency</th>
                        <th>Explainable Factors</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($predictions as $prediction)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $prediction->asset?->name ?? 'Asset' }}</div>
                                <div class="small text-secondary">{{ $prediction->asset?->asset_code }} · {{ $prediction->asset?->ward?->name ?? 'N/A' }}</div>
                            </td>
                            <td>
                                <div class="fw-bold">{{ number_format((float) $prediction->failure_recurrence_score, 1) }} / 100</div>
                            </td>
                            <td>
                                <span class="badge text-uppercase {{ in_array($prediction->maintenance_priority, ['critical', 'high']) ? 'bg-danger-subtle text-danger' : 'bg-info-subtle text-info' }}">
                                    {{ $prediction->maintenance_priority }}
                                </span>
                            </td>
                            <td class="text-capitalize">{{ str_replace('_', ' ', $prediction->risk_trend) }}</td>
                            <td>
                                <div class="small fw-semibold text-capitalize">{{ str_replace('_', ' ', $prediction->confidence_level) }}</div>
                                <div class="small text-secondary">{{ $prediction->data_sufficiency_note }}</div>
                            </td>
                            <td class="small text-secondary">
                                @php $f = $prediction->contributing_factors ?? []; @endphp
                                Incidents: {{ $f['incident_count'] ?? 0 }},
                                Inspections: {{ $f['inspection_count'] ?? 0 }},
                                Maintenance: {{ $f['maintenance_records'] ?? 0 }},
                                Condition: {{ $f['current_condition'] ?? 'unknown' }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $predictions->links() }}</div>
    </div>
@endif
@endsection
