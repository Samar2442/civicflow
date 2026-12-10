@extends('layouts.app')
@section('title', 'GIS Digital Twin Map')

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.css" />
<link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.Default.css" />
<style>
    #gis-map { height: 620px; width: 100%; border-radius: 0.375rem; }
</style>
@endpush

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h3 class="fw-bold mb-0">Infrastructure GIS Digital Twin</h3>
        <p class="text-muted mb-0">Interactive spatial registry (WGS84 / SRID 4326)</p>
    </div>
    <div class="btn-group btn-group-sm" role="group">
        <button type="button" id="btn-view-map" class="btn btn-primary active">Map View</button>
        <button type="button" id="btn-view-list" class="btn btn-outline-primary">List View</button>
    </div>
</div>

<div class="card p-3 mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small text-muted mb-1">Search Asset</label>
            <input type="text" id="filter-search" class="form-control form-control-sm" placeholder="Code, name, address...">
        </div>
        <div class="col-md-3">
            <label class="form-label small text-muted mb-1">Category</label>
            <select id="filter-category" class="form-select form-select-sm">
                <option value="">All Categories</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small text-muted mb-1">Ward</label>
            <select id="filter-ward" class="form-select form-select-sm">
                <option value="">All Wards</option>
                @foreach($wards as $ward)
                    <option value="{{ $ward->id }}">{{ $ward->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small text-muted mb-1">Condition</label>
            <select id="filter-condition" class="form-select form-select-sm">
                <option value="">All Conditions</option>
                @foreach($conditions as $cond)
                    <option value="{{ $cond->value }}">{{ $cond->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button type="button" id="btn-apply-filters" class="btn btn-primary btn-sm w-100">Apply</button>
            <button type="button" id="btn-reset-filters" class="btn btn-outline-secondary btn-sm">Reset</button>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div id="map-container" class="card p-2 position-relative">
            <div id="gis-loading" class="position-absolute top-50 start-50 translate-middle badge bg-dark p-2 d-none" style="z-index: 1000;">
                Loading GIS assets...
            </div>
            <div id="gis-map"></div>
        </div>

        <div id="list-container" class="card p-3 d-none">
            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <thead>
                        <tr>
                            <th>Asset ID</th>
                            <th>Name</th>
                            <th>Category</th>
                            <th>Ward</th>
                            <th>Condition</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody id="gis-list-body"></tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card p-4 h-100">
            <h5 class="fw-bold mb-3">Asset Detail Panel</h5>
            <div id="asset-detail-empty" class="text-muted small">
                Select any marker on the GIS map to inspect asset condition, department responsibility, inspection dates, and nearby context.
            </div>
            <div id="asset-detail-panel" class="d-none small">
                <div class="mb-2">
                    <span id="detail-code" class="badge bg-dark"></span>
                    <span id="detail-condition" class="badge"></span>
                    <span id="detail-status" class="badge bg-secondary"></span>
                </div>
                <h5 id="detail-name" class="fw-bold mb-1"></h5>
                <p id="detail-category" class="text-muted mb-3"></p>
                <dl class="row mb-3">
                    <dt class="col-5">Ward</dt><dd class="col-7" id="detail-ward"></dd>
                    <dt class="col-5">Department</dt><dd class="col-7" id="detail-department"></dd>
                    <dt class="col-5">Last Inspection</dt><dd class="col-7" id="detail-last-insp"></dd>
                    <dt class="col-5">Next Inspection</dt><dd class="col-7" id="detail-next-insp"></dd>
                    <dt class="col-5">Address</dt><dd class="col-7" id="detail-address"></dd>
                </dl>
                <a id="detail-link" href="#" class="btn btn-primary btn-sm w-100">Open Complete Asset Details</a>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://unpkg.com/leaflet.markercluster@1.5.3/dist/leaflet.markercluster.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const endpoint = @json(route('infrastructure.gis.assets'));
    const map = L.map('gis-map').setView([40.7145, -74.0030], 13);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    const clusterGroup = L.markerClusterGroup();
    map.addLayer(clusterGroup);

    const loadingEl = document.getElementById('gis-loading');
    const listBody = document.getElementById('gis-list-body');

    const showAssetDetail = (asset) => {
        document.getElementById('asset-detail-empty').classList.add('d-none');
        document.getElementById('asset-detail-panel').classList.remove('d-none');
        document.getElementById('detail-code').textContent = asset.asset_code;
        const condEl = document.getElementById('detail-condition');
        condEl.textContent = asset.condition_label;
        condEl.style.backgroundColor = asset.condition_color;
        document.getElementById('detail-status').textContent = asset.status_label;
        document.getElementById('detail-name').textContent = asset.name;
        document.getElementById('detail-category').textContent = asset.category || '';
        document.getElementById('detail-ward').textContent = asset.ward || 'N/A';
        document.getElementById('detail-department').textContent = asset.department || 'N/A';
        document.getElementById('detail-last-insp').textContent = asset.last_inspection || 'Never';
        document.getElementById('detail-next-insp').textContent = asset.next_inspection || 'Unscheduled';
        document.getElementById('detail-address').textContent = asset.address || 'N/A';
        document.getElementById('detail-link').href = asset.url;
    };

    const loadAssets = async () => {
        loadingEl.classList.remove('d-none');
        const params = new URLSearchParams();
        const search = document.getElementById('filter-search').value.trim();
        const category = document.getElementById('filter-category').value;
        const ward = document.getElementById('filter-ward').value;
        const condition = document.getElementById('filter-condition').value;

        if (search) params.set('search', search);
        if (category) params.set('category_id', category);
        if (ward) params.set('ward_id', ward);
        if (condition) params.set('condition', condition);

        const res = await fetch(`${endpoint}?${params.toString()}`, {
            headers: { 'Accept': 'application/json' }
        });
        const data = await res.json();
        loadingEl.classList.add('d-none');

        clusterGroup.clearLayers();
        listBody.innerHTML = '';

        const bounds = [];
        data.assets.forEach((asset) => {
            const icon = L.divIcon({
                className: 'civicflow-marker',
                html: `<div style="width:18px;height:18px;border-radius:50%;background:${asset.condition_color};border:3px solid ${asset.category_color};box-shadow:0 1px 4px rgba(0,0,0,0.4);"></div>`,
                iconSize: [18, 18],
                iconAnchor: [9, 9],
            });

            const marker = L.marker([asset.latitude, asset.longitude], { icon });
            marker.on('click', () => showAssetDetail(asset));
            clusterGroup.addLayer(marker);
            bounds.push([asset.latitude, asset.longitude]);

            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td><code>${asset.asset_code}</code></td>
                <td>${asset.name}</td>
                <td>${asset.category || ''}</td>
                <td>${asset.ward || ''}</td>
                <td><span class="badge" style="background:${asset.condition_color}">${asset.condition_label}</span></td>
                <td><a href="${asset.url}" class="btn btn-sm btn-outline-primary">Details</a></td>
            `;
            listBody.appendChild(tr);
        });

        if (bounds.length > 0) {
            map.fitBounds(bounds, { padding: [30, 30], maxZoom: 15 });
        }
    };

    document.getElementById('btn-apply-filters').addEventListener('click', loadAssets);
    document.getElementById('btn-reset-filters').addEventListener('click', () => {
        document.getElementById('filter-search').value = '';
        document.getElementById('filter-category').value = '';
        document.getElementById('filter-ward').value = '';
        document.getElementById('filter-condition').value = '';
        loadAssets();
    });

    document.getElementById('btn-view-map').addEventListener('click', () => {
        document.getElementById('map-container').classList.remove('d-none');
        document.getElementById('list-container').classList.add('d-none');
        map.invalidateSize();
    });
    document.getElementById('btn-view-list').addEventListener('click', () => {
        document.getElementById('map-container').classList.add('d-none');
        document.getElementById('list-container').classList.remove('d-none');
    });

    loadAssets();
});
</script>
@endpush
