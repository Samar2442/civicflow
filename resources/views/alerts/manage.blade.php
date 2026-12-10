@extends('layouts.app')

@section('title', 'Manage Emergency Alerts')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Emergency Alert Operations</h1>
        <p class="text-secondary mb-0">Publish, acknowledge, and withdraw municipal emergency notifications with full audit tracking.</p>
    </div>
    <a href="{{ route('alerts.public') }}" class="btn btn-outline-primary btn-sm">
        <i class="bi bi-eye me-1"></i> Public Alert Board
    </a>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="cf-card p-4">
            <h2 class="h5 fw-bold mb-3">Publish Emergency Alert</h2>
            <form method="POST" action="{{ route('alerts.store') }}">
                @csrf
                @if(auth()->user()->isSuperAdmin())
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Municipality</label>
                        <select name="municipality_id" class="form-select">
                            @foreach($municipalities as $municipality)
                                <option value="{{ $municipality->id }}">{{ $municipality->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Target Ward (optional)</label>
                    <select name="ward_id" class="form-select">
                        <option value="">All Wards</option>
                        @foreach($wards as $ward)
                            <option value="{{ $ward->id }}">{{ $ward->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Category</label>
                        <select name="category" class="form-select" required>
                            <option value="road_collapse">Road Collapse</option>
                            <option value="flooding">Flooding</option>
                            <option value="water_contamination">Water Contamination</option>
                            <option value="electrical_hazard">Electrical Hazard</option>
                            <option value="infrastructure_failure">Infrastructure Failure</option>
                            <option value="public_safety">Public Safety</option>
                            <option value="utility_disruption">Utility Disruption</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Severity</label>
                        <select name="severity" class="form-select" required>
                            <option value="advisory">Advisory</option>
                            <option value="warning">Warning</option>
                            <option value="critical">Critical</option>
                            <option value="emergency">Emergency</option>
                        </select>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Alert Title</label>
                    <input type="text" name="title" class="form-control" required maxlength="200" placeholder="e.g. Bridge Approach Closed Due to Structural Settlement">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Official Public Instructions</label>
                    <textarea name="instructions" class="form-control" rows="4" required maxlength="4000" placeholder="Provide clear safety instructions and detour guidance..."></textarea>
                </div>
                <button type="submit" class="btn btn-danger w-100">
                    <i class="bi bi-broadcast me-1"></i> Publish Official Alert
                </button>
            </form>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="cf-card p-4">
            <h2 class="h5 fw-bold mb-3">Alert Dispatch History</h2>
            @if($alerts->isEmpty())
                <p class="text-secondary mb-0">No emergency alerts published yet.</p>
            @else
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Code & Title</th>
                                <th>Severity</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($alerts as $alert)
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $alert->title }}</div>
                                        <div class="small text-secondary">{{ $alert->reference_code }} · {{ $alert->ward?->name ?? 'All Wards' }}</div>
                                    </td>
                                    <td><span class="badge bg-secondary-subtle text-dark text-uppercase">{{ $alert->severity }}</span></td>
                                    <td><span class="badge bg-primary-subtle text-primary text-uppercase">{{ $alert->status }}</span></td>
                                    <td>
                                        <div class="d-flex flex-wrap gap-1">
                                            @if($alert->status === 'active')
                                                <form method="POST" action="{{ route('alerts.acknowledge', $alert) }}">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-outline-success">Acknowledge</button>
                                                </form>
                                            @endif
                                            @if(in_array($alert->status, ['active', 'acknowledged'], true))
                                                <form method="POST" action="{{ route('alerts.withdraw', $alert) }}" class="d-flex gap-1">
                                                    @csrf
                                                    <input type="text" name="withdrawal_reason" class="form-control form-control-sm" placeholder="Reason" required minlength="5">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">Withdraw</button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-3">{{ $alerts->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
