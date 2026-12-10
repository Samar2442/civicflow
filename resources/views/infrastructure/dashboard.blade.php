@extends('layouts.app')
@section('title', 'Infrastructure Hub')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-0">Infrastructure Hub</h3>
        <p class="text-muted mb-0">Real-time operational overview of registered municipal assets</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('infrastructure.gis') }}" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-map me-1"></i>Open GIS Map
        </a>
        @can('create', \App\Models\Asset::class)
            <a href="{{ route('assets.create') }}" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-lg me-1"></i>Register Asset
            </a>
        @endcan
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card p-3">
            <div class="text-muted small">Visible Assets</div>
            <div class="fs-3 fw-bold">{{ $totalAssets }}</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card p-3">
            <div class="text-muted small">Poor / Critical Condition</div>
            <div class="fs-3 fw-bold text-danger">{{ $criticalAssets }}</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card p-3">
            <div class="text-muted small">Under Maintenance</div>
            <div class="fs-3 fw-bold text-warning">{{ $underMaintenance }}</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card p-3">
            <div class="text-muted small">Inspections Due (14d)</div>
            <div class="fs-3 fw-bold text-primary">{{ $dueInspections }}</div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card p-4 h-100">
            <h5 class="fw-bold mb-3">Assets by Category</h5>
            @forelse($byCategory as $row)
                <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                    <span>
                        <span class="d-inline-block rounded-circle me-2" style="width:10px;height:10px;background:{{ $row->marker_color }}"></span>
                        {{ $row->name }}
                    </span>
                    <span class="badge bg-light text-dark border">{{ $row->total }}</span>
                </div>
            @empty
                <p class="text-muted mb-0">No infrastructure assets registered yet.</p>
            @endforelse
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0">Recently Registered Assets</h5>
                <a href="{{ route('assets.index') }}" class="btn btn-sm btn-outline-secondary">View All</a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <thead>
                        <tr>
                            <th>Asset ID</th>
                            <th>Name</th>
                            <th>Ward</th>
                            <th>Condition</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentAssets as $asset)
                            <tr>
                                <td><a href="{{ route('assets.show', $asset) }}"><code>{{ $asset->asset_code }}</code></a></td>
                                <td>{{ $asset->name }}</td>
                                <td>{{ $asset->ward?->name }}</td>
                                <td><span class="badge {{ $asset->condition->badgeClass() }}">{{ $asset->condition->label() }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-muted text-center py-3">No assets found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
