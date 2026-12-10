@extends('layouts.app')
@section('title', 'Asset Registry')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-0">Infrastructure Asset Registry</h3>
        <p class="text-muted mb-0">Search, filter, and inspect registered municipal assets</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('infrastructure.gis') }}" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-map me-1"></i>Map View
        </a>
        @can('create', \App\Models\Asset::class)
            <a href="{{ route('assets.create') }}" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-lg me-1"></i>Add Asset
            </a>
        @endcan
    </div>
</div>

<div class="card p-3 mb-4">
    <form method="GET" action="{{ route('assets.index') }}" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small text-muted mb-1">Search</label>
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Code, name, address...">
        </div>
        <div class="col-md-2">
            <label class="form-label small text-muted mb-1">Category</label>
            <select name="category_id" class="form-select form-select-sm">
                <option value="">All Categories</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" @selected(request('category_id') == $cat->id)>{{ $cat->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small text-muted mb-1">Ward</label>
            <select name="ward_id" class="form-select form-select-sm">
                <option value="">All Wards</option>
                @foreach($wards as $ward)
                    <option value="{{ $ward->id }}" @selected(request('ward_id') == $ward->id)>{{ $ward->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small text-muted mb-1">Department</label>
            <select name="department_id" class="form-select form-select-sm">
                <option value="">All Departments</option>
                @foreach($departments as $dept)
                    <option value="{{ $dept->id }}" @selected(request('department_id') == $dept->id)>{{ $dept->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-1">
            <label class="form-label small text-muted mb-1">Condition</label>
            <select name="condition" class="form-select form-select-sm">
                <option value="">All</option>
                @foreach(\App\Enums\AssetCondition::cases() as $cond)
                    <option value="{{ $cond->value }}" @selected(request('condition') == $cond->value)>{{ $cond->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-primary btn-sm w-100">Filter</button>
            <a href="{{ route('assets.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="card p-3">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Asset ID</th>
                    <th>Name</th>
                    <th>Category</th>
                    <th>Ward</th>
                    <th>Department</th>
                    <th>Condition</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($assets as $asset)
                    <tr>
                        <td><code>{{ $asset->asset_code }}</code></td>
                        <td>
                            <a href="{{ route('assets.show', $asset) }}" class="fw-semibold text-decoration-none">{{ $asset->name }}</a>
                            <div class="small text-muted">{{ $asset->address ?? 'No address' }}</div>
                        </td>
                        <td>{{ $asset->category?->name }}</td>
                        <td>{{ $asset->ward?->name }}</td>
                        <td>{{ $asset->department?->name }}</td>
                        <td><span class="badge {{ $asset->condition->badgeClass() }}">{{ $asset->condition->label() }}</span></td>
                        <td><span class="badge {{ $asset->operational_status->badgeClass() }}">{{ $asset->operational_status->label() }}</span></td>
                        <td class="text-end">
                            <a href="{{ route('assets.show', $asset) }}" class="btn btn-sm btn-outline-primary">View</a>
                            @can('update', $asset)
                                <a href="{{ route('assets.edit', $asset) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">
                            No assets match your current filters.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $assets->links() }}</div>
</div>
@endsection
