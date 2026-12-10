@extends('layouts.app')
@section('title', 'Risk Assessment — ' . $incident->reference_code)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-0">Risk Assessment: <code>{{ $incident->reference_code }}</code></h3>
        <p class="text-muted mb-0">{{ $incident->title }}</p>
    </div>
    <div class="d-flex gap-2">
        @can('validate', $incident)
            <form method="POST" action="{{ route('staff.risk.reassess', $incident) }}">
                @csrf
                <button type="submit" class="btn btn-primary btn-sm">Recalculate Risk</button>
            </form>
        @endcan
        <a href="{{ route('staff.risk.queue') }}" class="btn btn-outline-secondary btn-sm">Risk Queue</a>
    </div>
</div>

@if($assessment = $incident->latestRiskAssessment)
    <div class="card p-4 mb-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <div class="text-muted small">Final Risk Score</div>
                <div class="display-6 fw-bold">{{ $assessment->final_score }} / 100</div>
            </div>
            <div class="text-end">
                <span class="badge fs-6 {{ $assessment->classification->badgeClass() }}">{{ $assessment->classification->label() }}</span>
                <div class="small text-muted mt-1">Version {{ $assessment->calculation_version }} &bull; {{ $assessment->assessed_at->format('Y-m-d H:i') }}</div>
            </div>
        </div>
        <div class="alert alert-light border small mb-3">
            <strong>Recommended Action:</strong> {{ $assessment->classification->recommendation() }}
        </div>

        @if(!empty($assessment->missing_data_warnings))
            <div class="alert alert-warning small">
                <strong>Missing Data Warnings:</strong>
                <ul class="mb-0 mt-1">
                    @foreach($assessment->missing_data_warnings as $w)
                        <li>{{ $w }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <h6 class="fw-bold mt-3 mb-2">Factor Breakdown</h6>
        <div class="table-responsive">
            <table class="table table-sm align-middle">
                <thead>
                    <tr>
                        <th>Factor</th>
                        <th>Weight</th>
                        <th>Raw Score</th>
                        <th>Weighted</th>
                        <th>Explanation</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($assessment->factors as $f)
                        <tr>
                            <td class="fw-semibold">{{ $f->factor_label }} @if($f->is_missing_data)<span class="badge bg-warning text-dark">Baseline</span>@endif</td>
                            <td>{{ (float)$f->weight * 100 }}%</td>
                            <td>{{ $f->raw_score }}</td>
                            <td><strong>{{ $f->weighted_score }}</strong></td>
                            <td class="small text-muted">{{ $f->explanation }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@else
    <div class="alert alert-info">No risk assessment has been computed yet.</div>
@endif

<div class="card p-4">
    <h5 class="fw-bold mb-3">Reassessment History</h5>
    <div class="table-responsive">
        <table class="table table-sm">
            <thead><tr><th>Timestamp</th><th>Trigger</th><th>Previous</th><th>New Score</th><th>Classification</th></tr></thead>
            <tbody>
                @forelse($incident->riskScoreHistory as $h)
                    <tr>
                        <td>{{ $h->recorded_at->format('Y-m-d H:i:s') }}</td>
                        <td><code>{{ $h->trigger_event }}</code></td>
                        <td>{{ $h->previous_score ?? '-' }}</td>
                        <td><strong>{{ $h->new_score }}</strong></td>
                        <td>{{ $h->new_classification->label() }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-muted text-center">No history recorded.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
