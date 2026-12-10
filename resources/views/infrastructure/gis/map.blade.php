@extends('layouts.app')
@section('title', 'GIS Digital Twin Map')

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.css" />
<link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.Default.css" />
<style>
    #gis-map { height: 640px; width: 100%; border-radius: 12px; }
    .cf-gis-legend { display: flex; flex-wrap: wrap; gap: 0.75rem; font-size: 0.78rem; color: var(--cf-slate); }
    .cf-legend-dot { width: 10px; height: 10px; border-radius: 50%; display: inline-block; margin-right: 4px; }
</style>
@endpush

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h2 class="cf-page-title">Infrastructure GIS Digital Twin</h2>
        <p class="cf-page-subtitle">Spatial asset registry (WGS84 / SRID 4326) with live condition telemetry</p>
    </div>
    <div class="d-flex align-items-center gap-3">
        <div class="cf-gis-legend d-none d-xl-flex">
            <span><span class="cf-legend-dot" style="background:#16A36A;"></span>Excellent</span>
            <span><span class="cf-legend-dot" style="background:#315EFB;"></span>Good</span>
            <span><span class="cf-legend-dot" style="background:#E9A23B;"></span>Fair / Poor</span>
            <span><span class="cf-legend-dot" style="background:#E05252;"></span>Critical</span>
        </div>
        <div class="btn-group btn-group-sm" role="group">
            <button type="button" id="btn-view-map" class="btn btn-primary active">Map View</button>
            <button type="button" id="btn-view-list" class="btn btn-outline-secondary">List View</button>
        </div>
    </div>
</div>

<div class="card p-3 mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small mb-1">Search Asset</label>
            <input type="text" id="filter-search" class="form-control form-control-sm" placeholder="Code, name, address...">
        </div>
        <div class="col-md-3">
            <label class="form-label small mb-1">Category</label>
            <select id="filter-category" class="form-select form-select-sm">
                <option value="">All Categories</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">Ward</label>
            <select id="filter-ward" class="form-select form-select-sm">
                <option value="">All Wards</option>
                @foreach($wards as $ward)
                    <option value="{{ $ward->id }}">{{ $ward->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">Condition</label>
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
    <div class="d-flex flex-wrap gap-3 mt-3 pt-2 border-top small">
        <span class="fw-semibold text-secondary">Layers:</span>
        <label class="form-check-label"><input type="checkbox" class="form-check-input me-1 gis-layer-toggle" data-layer="assets" checked> Infrastructure Assets</label>
        <label class="form-check-label"><input type="checkbox" class="form-check-input me-1 gis-layer-toggle" data-layer="incidents" checked> Active Incidents</label>
        <label class="form-check-label"><input type="checkbox" class="form-check-input me-1 gis-layer-toggle" data-layer="critical" checked> Critical Risk Zones</label>
        <label class="form-check-label"><input type="checkbox" class="form-check-input me-1 gis-layer-toggle" data-layer="alerts" checked> Emergency Alerts</label>
        <label class="form-check-label"><input type="checkbox" class="form-check-input me-1 gis-layer-toggle" data-layer="workorders"> Completed Work Orders</label>
        <label class="form-check-label"><input type="checkbox" class="form-check-input me-1 gis-layer-toggle" data-layer="heatmap"> Incident Heatmap</label>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div id="map-container" class="card p-2 position-relative">
            <div id="gis-loading" class="position-absolute top-50 start-50 translate-middle bg-white border shadow-sm rounded-pill px-3 py-2 small d-none" style="z-index: 1000;">
                <span class="spinner-border spinner-border-sm text-primary me-1"></span> Loading GIS assets...
            </div>
            <div id="gis-map"></div>
        </div>

        <div id="list-container" class="card p-3 d-none">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead><tr><th>Asset ID</th><th>Name</th><th>Category</th><th>Ward</th><th>Condition</th><th>Action</th></tr></thead>
                    <tbody id="gis-list-body"></tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card p-4 h-100">
            <h5 class="cf-section-title mb-3">Asset Detail Drawer</h5>
            <div id="asset-detail-empty" class="cf-text-slate small py-4 text-center">
                <i class="bi bi-cursor fs-3 d-block mb-2 text-muted"></i>
                Select any marker on the GIS map to inspect asset condition, department responsibility, and inspection schedule.
            </div>
            <div id="asset-detail-panel" class="d-none small">
                <div class="d-flex flex-wrap gap-1 mb-2">
                    <span id="detail-code" class="badge bg-dark"></span>
                    <span id="detail-condition" class="badge text-white"></span>
                    <span id="detail-status" class="badge bg-light text-dark border"></span>
                </div>
                <h5 id="detail-name" class="fw-bold mb-1"></h5>
                <p id="detail-category" class="cf-text-slate mb-3"></p>
                <dl class="row mb-3">
                    <dt class="col-5 cf-text-slate">Ward</dt><dd class="col-7" id="detail-ward"></dd>
                    <dt class="col-5 cf-text-slate">Department</dt><dd class="col-7" id="detail-department"></dd>
                    <dt class="col-5 cf-text-slate">Last Inspection</dt><dd class="col-7" id="detail-last-insp"></dd>
                    <dt class="col-5 cf-text-slate">Next Inspection</dt><dd class="col-7" id="detail-next-insp"></dd>
                    <dt class="col-5 cf-text-slate">Address</dt><dd class="col-7" id="detail-address"></dd>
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
<script src="https://unpkg.com/leaflet.heat@0.2.0/dist/leaflet-heat.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const endpoint = @json(route('infrastructure.gis.assets'));
    const layersEndpoint = @json(route('infrastructure.gis.layers'));
    const map = L.map('gis-map').setView([40.7145, -74.0030], 13);

    L.tileLayer('https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png', {
        attribution: '&copy; OpenStreetMap &copy; CARTO',
        maxZoom: 19
    }).addTo(map);

    const clusterGroup = L.markerClusterGroup();
    map.addLayer(clusterGroup);

    const incidentLayer = L.layerGroup().addTo(map);
    const criticalLayer = L.layerGroup().addTo(map);
    const alertLayer = L.layerGroup().addTo(map);
    const workOrderLayer = L.layerGroup();
    let heatLayer = null;

    const loadOperationalLayers = async () => {
        const params = new URLSearchParams();
        const wardVal = document.getElementById('filter-ward').value.trim();
        if (wardVal) params.set('ward_id', wardVal);

        const res = await fetch(`${layersEndpoint}?${params.toString()}`, { headers: { 'Accept': 'application/json' } });
        if (!res.ok) return;
        const data = await res.json();

        incidentLayer.clearLayers();
        criticalLayer.clearLayers();
        alertLayer.clearLayers();
        workOrderLayer.clearLayers();
        if (heatLayer) { map.removeLayer(heatLayer); heatLayer = null; }

        const heatPoints = [];
        (data.incidents || []).forEach((inc) => {
            heatPoints.push([inc.latitude, inc.longitude, Math.max(0.3, (inc.risk_score || 50) / 100)]);
            L.circleMarker([inc.latitude, inc.longitude], { radius: 6, color: '#EA8A35', fillOpacity: 0.8 })
                .bindPopup(`<strong>${inc.reference_code}</strong><br>${inc.title}<br>Risk: ${inc.risk_score ?? 'N/A'}`)
                .addTo(incidentLayer);
        });

        (data.critical_zones || []).forEach((cz) => {
            L.circle([cz.latitude, cz.longitude], { radius: 180, color: '#DC4444', fillColor: '#DC4444', fillOpacity: 0.18 })
                .bindPopup(`<strong>Critical Risk Zone</strong><br>${cz.reference_code}: ${cz.title}`)
                .addTo(criticalLayer);
        });

        (data.emergency_alerts || []).forEach((al) => {
            L.circleMarker([al.latitude, al.longitude], { radius: 9, color: '#DC4444', fillColor: '#DC4444', fillOpacity: 0.9 })
                .bindPopup(`<strong>ALERT: ${al.alert_code}</strong><br>${al.title} (${al.severity})`)
                .addTo(alertLayer);
        });

        (data.completed_work_orders || []).forEach((wo) => {
            L.circleMarker([wo.latitude, wo.longitude], { radius: 6, color: '#16A36A', fillOpacity: 0.85 })
                .bindPopup(`<strong>Completed: ${wo.reference_code}</strong><br>${wo.title}`)
                .addTo(workOrderLayer);
        });

        if (typeof L.heatLayer === 'function' && heatPoints.length > 0) {
            heatLayer = L.heatLayer(heatPoints, { radius: 24, blur: 18 });
            const heatToggle = document.querySelector('.gis-layer-toggle[data-layer="heatmap"]');
            if (heatToggle && heatToggle.checked) heatLayer.addTo(map);
        }
    };

    document.querySelectorAll('.gis-layer-toggle').forEach((cb) => {
        cb.addEventListener('change', () => {
            const mapLayer = {
                assets: clusterGroup,
                incidents: incidentLayer,
                critical: criticalLayer,
                alerts: alertLayer,
                workorders: workOrderLayer,
                heatmap: heatLayer,
            }[cb.dataset.layer];
            if (!mapLayer) return;
            if (cb.checked) map.addLayer(mapLayer); else map.removeLayer(mapLayer);
        });
    });

    const loadingEl = document.getElementById('gis-loading');
    const listBody = document.getElementById('gis-list-body');
    const conditionColors = { excellent: '#16A36A', good: '#315EFB', fair: '#E9A23B', poor: '#E9A23B', critical: '#E05252' };

    const showAssetDetail = (asset) => {
        document.getElementById('asset-detail-empty').classList.add('d-none');
        document.getElementById('asset-detail-panel').classList.remove('d-none');
        document.getElementById('detail-code').textContent = asset.asset_code;
        const condEl = document.getElementById('detail-condition');
        condEl.textContent = asset.condition_label;
        condEl.style.backgroundColor = conditionColors[asset.condition] || '#315EFB';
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
        ['search', 'category', 'ward', 'condition'].forEach((k) => {
            const val = document.getElementById(`filter-${k}`).value.trim();
            if (val) params.set(k === 'category' ? 'category_id' : (k === 'ward' ? 'ward_id' : k), val);
        });

        const res = await fetch(`${endpoint}?${params.toString()}`, { headers: { 'Accept': 'application/json' } });
        const data = await res.json();
        loadingEl.classList.add('d-none');

        clusterGroup.clearLayers();
        listBody.innerHTML = '';
        const bounds = [];

        data.assets.forEach((asset) => {
            const color = conditionColors[asset.condition] || '#315EFB';
            const icon = L.divIcon({
                className: 'civicflow-marker',
                html: `<div style="width:16px;height:16px;border-radius:50%;background:${color};border:3px solid #FFFFFF;box-shadow:0 2px 6px rgba(23,43,77,0.35);"></div>`,
                iconSize: [16, 16],
                iconAnchor: [8, 8],
            });

            const marker = L.marker([asset.latitude, asset.longitude], { icon });
            marker.on('click', () => showAssetDetail(asset));
            clusterGroup.addLayer(marker);
            bounds.push([asset.latitude, asset.longitude]);

            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td><code>${asset.asset_code}</code></td>
                <td class="fw-medium">${asset.name}</td>
                <td>${asset.category || ''}</td>
                <td>${asset.ward || ''}</td>
                <td><span class="badge text-white" style="background:${color}">${asset.condition_label}</span></td>
                <td><a href="${asset.url}" class="btn btn-sm btn-outline-primary">Details</a></td>
            `;
            listBody.appendChild(tr);
        });

        if (bounds.length > 0) map.fitBounds(bounds, { padding: [30, 30], maxZoom: 15 });
    };

    document.getElementById('btn-apply-filters').addEventListener('click', () => { loadAssets(); loadOperationalLayers(); });
    document.getElementById('btn-reset-filters').addEventListener('click', () => {
        ['search', 'category', 'ward', 'condition'].forEach((k) => document.getElementById(`filter-${k}`).value = '');
        loadAssets();
        loadOperationalLayers();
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
    loadOperationalLayers();
});
</script>
@endpush
