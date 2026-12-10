@extends('layouts.app')
@section('title', 'Register New Asset')

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
@endpush

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="fw-bold mb-0">Register Infrastructure Asset</h3>
    <a href="{{ route('assets.index') }}" class="btn btn-outline-secondary btn-sm">Back to Registry</a>
</div>

<div class="card p-4">
    <form method="POST" action="{{ route('assets.store') }}">
        @csrf
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Permanent Asset ID (Optional — auto-generated if blank)</label>
                <input type="text" name="asset_code" value="{{ old('asset_code') }}" class="form-control" placeholder="e.g. METRO-01-RDS-0005">
            </div>
            <div class="col-md-4">
                <label class="form-label">Asset Name *</label>
                <input type="text" name="name" value="{{ old('name') }}" class="form-control" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Category *</label>
                <select name="category_id" class="form-select" required>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" @selected(old('category_id') == $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>

            @if(auth()->user()->isSuperAdmin())
                <div class="col-md-4">
                    <label class="form-label">Municipality *</label>
                    <select name="municipality_id" class="form-select" required>
                        @foreach($municipalities as $mun)
                            <option value="{{ $mun->id }}" @selected(old('municipality_id') == $mun->id)>{{ $mun->name }}</option>
                        @endforeach
                    </select>
                </div>
            @else
                <input type="hidden" name="municipality_id" value="{{ auth()->user()->municipality_id }}">
            @endif

            <div class="col-md-4">
                <label class="form-label">Ward *</label>
                <select name="ward_id" class="form-select" required>
                    @foreach($wards as $ward)
                        <option value="{{ $ward->id }}" @selected(old('ward_id') == $ward->id)>{{ $ward->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Responsible Department *</label>
                <select name="department_id" class="form-select" required>
                    @foreach($departments as $dept)
                        <option value="{{ $dept->id }}" @selected(old('department_id') == $dept->id)>{{ $dept->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-4">
                <label class="form-label">Condition *</label>
                <select name="condition" class="form-select" required>
                    @foreach($conditions as $cond)
                        <option value="{{ $cond->value }}" @selected(old('condition', 'good') == $cond->value)>{{ $cond->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Operational Status *</label>
                <select name="operational_status" class="form-select" required>
                    @foreach($statuses as $status)
                        <option value="{{ $status->value }}" @selected(old('operational_status', 'operational') == $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Estimated Replacement Cost</label>
                <input type="number" step="0.01" min="0" name="estimated_replacement_cost" value="{{ old('estimated_replacement_cost') }}" class="form-control">
            </div>

            <div class="col-md-4">
                <label class="form-label">Latitude (WGS84) *</label>
                <input type="number" step="0.0000001" id="latitude" name="latitude" value="{{ old('latitude', '40.7128000') }}" class="form-control" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Longitude (WGS84) *</label>
                <input type="number" step="0.0000001" id="longitude" name="longitude" value="{{ old('longitude', '-74.0060000') }}" class="form-control" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Street Address / Landmark</label>
                <input type="text" name="address" value="{{ old('address') }}" class="form-control">
            </div>

            <div class="col-12">
                <div id="picker-map" style="height: 240px;" class="rounded border"></div>
                <div class="form-text">Click anywhere on the map to set asset coordinates.</div>
            </div>

            <div class="col-md-3">
                <label class="form-label">Installation Date</label>
                <input type="date" name="installation_date" value="{{ old('installation_date') }}" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="form-label">Next Inspection Date</label>
                <input type="date" name="next_inspection_at" value="{{ old('next_inspection_at') }}" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="form-label">Ownership Type</label>
                <input type="text" name="ownership_type" value="{{ old('ownership_type', 'municipal') }}" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="form-label">Owner / Agency Name</label>
                <input type="text" name="owner_name" value="{{ old('owner_name') }}" class="form-control">
            </div>

            <div class="col-md-6">
                <label class="form-label">Warranty Provider</label>
                <input type="text" name="warranty_provider" value="{{ old('warranty_provider') }}" class="form-control">
            </div>
            <div class="col-md-6">
                <label class="form-label">Warranty Expiry</label>
                <input type="date" name="warranty_expires_at" value="{{ old('warranty_expires_at') }}" class="form-control">
            </div>

            <div class="col-12">
                <label class="form-label">Description</label>
                <textarea name="description" rows="3" class="form-control">{{ old('description') }}</textarea>
            </div>

            <div class="col-12">
                <div class="form-check">
                    <input type="checkbox" name="is_public" value="1" id="is_public" class="form-check-input" @checked(old('is_public', true))>
                    <label for="is_public" class="form-check-label">Visible on Public Citizen Registry & GIS Map</label>
                </div>
            </div>
        </div>

        <div class="mt-4 d-flex gap-2">
            <button type="submit" class="btn btn-primary">Register Asset</button>
            <a href="{{ route('assets.index') }}" class="btn btn-outline-secondary">Cancel</a>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const latInput = document.getElementById('latitude');
    const lngInput = document.getElementById('longitude');
    const initLat = parseFloat(latInput.value) || 40.7128;
    const initLng = parseFloat(lngInput.value) || -74.0060;

    const map = L.map('picker-map').setView([initLat, initLng], 14);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    let marker = L.marker([initLat, initLng], { draggable: true }).addTo(map);
    const updateCoords = (lat, lng) => {
        latInput.value = lat.toFixed(7);
        lngInput.value = lng.toFixed(7);
    };

    map.on('click', (e) => {
        marker.setLatLng(e.latlng);
        updateCoords(e.latlng.lat, e.latlng.lng);
    });
    marker.on('dragend', () => {
        const pos = marker.getLatLng();
        updateCoords(pos.lat, pos.lng);
    });
});
</script>
@endpush
