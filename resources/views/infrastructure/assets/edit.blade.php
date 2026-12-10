@extends('layouts.app')
@section('title', 'Edit ' . $asset->asset_code)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="fw-bold mb-0">Edit Asset: <code>{{ $asset->asset_code }}</code></h3>
    <a href="{{ route('assets.show', $asset) }}" class="btn btn-outline-secondary btn-sm">Back to Details</a>
</div>

<div class="card p-4">
    <form method="POST" action="{{ route('assets.update', $asset) }}">
        @csrf
        @method('PUT')
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Permanent Asset ID</label>
                <input type="text" value="{{ $asset->asset_code }}" class="form-control" disabled>
            </div>
            <div class="col-md-4">
                <label class="form-label">Asset Name *</label>
                <input type="text" name="name" value="{{ old('name', $asset->name) }}" class="form-control" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Category *</label>
                <select name="category_id" class="form-select" required>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" @selected(old('category_id', $asset->category_id) == $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-4">
                <label class="form-label">Ward *</label>
                <select name="ward_id" class="form-select" required>
                    @foreach($wards as $ward)
                        <option value="{{ $ward->id }}" @selected(old('ward_id', $asset->ward_id) == $ward->id)>{{ $ward->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Department *</label>
                <select name="department_id" class="form-select" required>
                    @foreach($departments as $dept)
                        <option value="{{ $dept->id }}" @selected(old('department_id', $asset->department_id) == $dept->id)>{{ $dept->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Estimated Replacement Cost</label>
                <input type="number" step="0.01" min="0" name="estimated_replacement_cost" value="{{ old('estimated_replacement_cost', $asset->estimated_replacement_cost) }}" class="form-control">
            </div>

            <div class="col-md-4">
                <label class="form-label">Condition *</label>
                <select name="condition" class="form-select" required>
                    @foreach($conditions as $cond)
                        <option value="{{ $cond->value }}" @selected(old('condition', $asset->condition->value) == $cond->value)>{{ $cond->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Operational Status *</label>
                <select name="operational_status" class="form-select" required>
                    @foreach($statuses as $status)
                        <option value="{{ $status->value }}" @selected(old('operational_status', $asset->operational_status->value) == $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Reason for Status/Condition Change</label>
                <input type="text" name="status_reason" value="{{ old('status_reason') }}" class="form-control">
            </div>

            <div class="col-md-4">
                <label class="form-label">Latitude *</label>
                <input type="number" step="0.0000001" name="latitude" value="{{ old('latitude', $asset->latitude) }}" class="form-control" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Longitude *</label>
                <input type="number" step="0.0000001" name="longitude" value="{{ old('longitude', $asset->longitude) }}" class="form-control" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Address</label>
                <input type="text" name="address" value="{{ old('address', $asset->address) }}" class="form-control">
            </div>

            <div class="col-12">
                <label class="form-label">Description</label>
                <textarea name="description" rows="3" class="form-control">{{ old('description', $asset->description) }}</textarea>
            </div>

            <div class="col-12">
                <div class="form-check">
                    <input type="checkbox" name="is_public" value="1" id="is_public" class="form-check-input" @checked(old('is_public', $asset->is_public))>
                    <label for="is_public" class="form-check-label">Visible on Public Citizen Registry & GIS Map</label>
                </div>
            </div>
        </div>

        <div class="mt-4 d-flex gap-2">
            <button type="submit" class="btn btn-primary">Save Changes</button>
            <a href="{{ route('assets.show', $asset) }}" class="btn btn-outline-secondary">Cancel</a>
        </div>
    </form>
</div>
@endsection
