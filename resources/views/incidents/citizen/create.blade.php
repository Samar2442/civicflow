@extends('layouts.app')
@section('title', 'Report Infrastructure Issue')

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
@endpush

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-0">Report an Infrastructure Issue</h3>
        <p class="text-muted mb-0">Provide accurate location and evidence for rapid municipal response</p>
    </div>
    <a href="{{ route('citizen.incidents.index') }}" class="btn btn-outline-secondary btn-sm">My Incidents</a>
</div>

<div class="card p-4">
    <form method="POST" action="{{ route('citizen.incidents.store') }}" enctype="multipart/form-data">
        @csrf
        <div class="row g-3">
            <div class="col-md-8">
                <label class="form-label">Incident Title *</label>
                <input type="text" name="title" value="{{ old('title') }}" class="form-control" placeholder="e.g. Deep pothole near Oak Street crosswalk" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Observed Date & Time</label>
                <input type="datetime-local" name="observed_at" value="{{ old('observed_at', now()->format('Y-m-d\TH:i')) }}" class="form-control">
            </div>

            <div class="col-md-4">
                <label class="form-label">Category *</label>
                <select name="category_id" id="category_id" class="form-select" required>
                    <option value="">Select Category...</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" data-subcategories='@json($cat->subcategories ?? [])' @selected(old('category_id') == $cat->id)>
                            {{ $cat->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Subcategory</label>
                <select name="subcategory" id="subcategory" class="form-select">
                    <option value="">Select Subcategory (Optional)</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Related Infrastructure Asset (Optional)</label>
                <select name="asset_id" class="form-select">
                    <option value="">Unregistered / Unknown Asset</option>
                    @foreach($assets as $asset)
                        <option value="{{ $asset->id }}" @selected(old('asset_id') == $asset->id)>
                            {{ $asset->asset_code }} — {{ $asset->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            @if(auth()->user()->isSuperAdmin() || !auth()->user()->municipality_id)
                <div class="col-md-6">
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

            <div class="col-md-6">
                <label class="form-label">Ward *</label>
                <select name="ward_id" class="form-select" required>
                    @foreach($wards as $ward)
                        <option value="{{ $ward->id }}" @selected(old('ward_id') == $ward->id)>{{ $ward->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-12">
                <label class="form-label">Detailed Description *</label>
                <textarea name="description" rows="4" class="form-control" placeholder="Describe the issue, severity, and safety hazards..." required>{{ old('description') }}</textarea>
            </div>

            <div class="col-md-4">
                <label class="form-label">Address / Landmark</label>
                <input type="text" name="address" value="{{ old('address') }}" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="form-label">Latitude *</label>
                <input type="number" step="0.0000001" id="latitude" name="latitude" value="{{ old('latitude', '40.7128000') }}" class="form-control" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Longitude *</label>
                <input type="number" step="0.0000001" id="longitude" name="longitude" value="{{ old('longitude', '-74.0060000') }}" class="form-control" required>
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="button" id="btn-geolocate" class="btn btn-outline-primary btn-sm w-100">
                    <i class="bi bi-crosshair me-1"></i>Use My GPS
                </button>
            </div>

            <div class="col-12">
                <div id="report-map" style="height: 260px;" class="rounded border"></div>
                <div class="form-text">Click on the map or drag the pin to mark the exact problem location.</div>
            </div>

            <div class="col-md-6">
                <label class="form-label">Contact Phone</label>
                <input type="text" name="reporter_phone" value="{{ old('reporter_phone', auth()->user()->phone) }}" class="form-control">
            </div>
            <div class="col-md-6">
                <label class="form-label">Contact Email</label>
                <input type="email" name="reporter_email" value="{{ old('reporter_email', auth()->user()->email) }}" class="form-control">
            </div>

            <div class="col-12">
                <label class="form-label">Supporting Evidence (JPG, PNG, WEBP, PDF, MP4 — up to 5 files, max 15MB each)</label>
                <input type="file" name="evidence[]" class="form-control" multiple accept=".jpg,.jpeg,.png,.webp,.pdf,.mp4">
            </div>

            <div class="col-12">
                <div class="form-check">
                    <input type="checkbox" name="consent_accepted" value="1" id="consent_accepted" class="form-check-input" required @checked(old('consent_accepted', true))>
                    <label for="consent_accepted" class="form-check-label small">
                        I confirm this report is accurate to the best of my knowledge and consent to municipal review.
                    </label>
                </div>
            </div>
        </div>

        <div class="mt-4 d-flex gap-2">
            <button type="submit" class="btn btn-primary">Submit Incident Report</button>
            <button type="submit" name="save_as_draft" value="1" class="btn btn-outline-secondary">Save as Draft</button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const catSelect = document.getElementById('category_id');
    const subSelect = document.getElementById('subcategory');
    const populateSubs = () => {
        const opt = catSelect.options[catSelect.selectedIndex];
        const subs = opt && opt.dataset.subcategories ? JSON.parse(opt.dataset.subcategories) : [];
        subSelect.innerHTML = '<option value="">Select Subcategory (Optional)</option>';
        subs.forEach((s) => {
            const o = document.createElement('option');
            o.value = s;
            o.textContent = s;
            subSelect.appendChild(o);
        });
    };
    catSelect.addEventListener('change', populateSubs);
    populateSubs();

    const latInput = document.getElementById('latitude');
    const lngInput = document.getElementById('longitude');
    const initLat = parseFloat(latInput.value) || 40.7128;
    const initLng = parseFloat(lngInput.value) || -74.0060;

    const map = L.map('report-map').setView([initLat, initLng], 14);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    const marker = L.marker([initLat, initLng], { draggable: true }).addTo(map);
    const setCoords = (lat, lng) => {
        latInput.value = lat.toFixed(7);
        lngInput.value = lng.toFixed(7);
        marker.setLatLng([lat, lng]);
    };

    map.on('click', (e) => setCoords(e.latlng.lat, e.latlng.lng));
    marker.on('dragend', () => {
        const p = marker.getLatLng();
        setCoords(p.lat, p.lng);
    });

    document.getElementById('btn-geolocate').addEventListener('click', () => {
        if (!navigator.geolocation) {
            alert('Geolocation is not supported by your browser. Please select the location manually on the map.');
            return;
        }
        navigator.geolocation.getCurrentPosition(
            (pos) => {
                setCoords(pos.coords.latitude, pos.coords.longitude);
                map.setView([pos.coords.latitude, pos.coords.longitude], 16);
            },
            () => alert('Location access denied or unavailable. Please click on the map to set coordinates.')
        );
    });
});
</script>
@endpush
