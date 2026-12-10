@extends('layouts.app')
@section('title', 'Risk Priority Queue')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-0">Dynamic Infrastructure Risk Queue</h3>
        <p class="text-muted mb-0">Explainable multi-factor risk prioritization (Version {{ $config->version }})</p>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card p-3">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Risk Score</th>
                            <th>Classification</th>
                            <th>Reference</th>
                            <th>Title</th>
                            <th>Ward</th>
                            <th class="text-end">Details</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($incidents as $inc)
                            <tr>
                                <td class="fw-bold">{{ $inc->risk_score !== null ? number_format((float)$inc->risk_score, 1) . '/100' : 'Pending' }}</td>
                                <td><span class="badge {{ $inc->priority_level->badgeClass() }}">{{ $inc->priority_level->label() }}</span></td>
                                <td><a href="{{ route('staff.incidents.show', $inc) }}"><code>{{ $inc->reference_code }}</code></a></td>
                                <td>{{ $inc->title }}</td>
                                <td>{{ $inc->ward?->name }}</td>
                                <td class="text-end">
                                    <a href="{{ route('staff.risk.show', $inc) }}" class="btn btn-sm btn-outline-primary">Explain</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">No incidents in queue.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $incidents->links() }}</div>
        </div>
    </div>

    @if(auth()->user()->isSuperAdmin() || auth()->user()->hasPermission('risk.configure'))
        <div class="col-lg-4">
            <div class="card p-4">
                <h5 class="fw-bold mb-2">Risk Policy Weights</h5>
                <p class="small text-muted">Weights must sum to <code>1.00</code>.</p>
                <form method="POST" action="{{ route('staff.risk.configure') }}">
                    @csrf
                    @foreach($config->weights as $key => $val)
                        <div class="mb-2">
                            <label class="form-label small">{{ ucwords(str_replace('_', ' ', $key)) }}</label>
                            <input type="number" step="0.01" min="0" max="1" name="{{ $key }}" value="{{ $val }}" class="form-control form-control-sm" required>
                        </div>
                    @endforeach
                    <button type="submit" class="btn btn-primary btn-sm w-100 mt-2">Save Policy Weights</button>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection
