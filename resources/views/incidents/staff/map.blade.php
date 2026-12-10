@extends('layouts.app')
@section('title', 'Incident Geographic Map')

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
@endpush

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h3 class="fw-bold mb-0">Incident Geographic Map</h3>
        <p class="text-muted mb-0">Spatial view of reported infrastructure incidents</p>
    </div>
    <a href="{{ route('staff.incidents.index') }}" class="btn btn-outline-secondary btn-sm">Incident Queue</a>
</div>

<div class="card p-2">
    <div id="incident-map" style="height: 600px; width: 100%;"></div>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const incidents = @json($incidents);
    const map = L.map('incident-map').setView([40.7145, -74.0030], 13);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    const bounds = [];
    incidents.forEach((inc) => {
        const lat = parseFloat(inc.latitude);
        const lng = parseFloat(inc.longitude);
        bounds.push([lat, lng]);
        const m = L.marker([lat, lng]).addTo(map);
        m.bindPopup(`<strong>${inc.reference_code}</strong><br>${inc.title}<br><a href="/incidents/${inc.id}">Open Details</a>`);
    });
    if (bounds.length > 0) {
        map.fitBounds(bounds, { padding: [30, 30], maxZoom: 15 });
    }
});
</script>
@endpush
