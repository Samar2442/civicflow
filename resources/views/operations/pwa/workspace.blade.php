@extends('layouts.app')

@section('title', 'Field Officer Offline PWA Workspace')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Field Officer Offline Workspace</h1>
        <p class="text-secondary mb-0">Cache assigned inspections for offline field work, capture GPS coordinates, and synchronize queued updates.</p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <span id="pwa-connection-badge" class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2">Online</span>
        <button type="button" id="pwa-cache-btn" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-cloud-download me-1"></i> Cache Tasks Offline
        </button>
        <button type="button" id="pwa-sync-btn" class="btn btn-primary btn-sm">
            <i class="bi bi-arrow-repeat me-1"></i> Sync Queued (<span id="pwa-pending-count">0</span>)
        </button>
    </div>
</div>

<div id="pwa-feedback" class="alert d-none mb-4" role="alert"></div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="cf-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h5 fw-bold mb-0">Assigned Field Inspections</h2>
                <span class="badge bg-light text-dark border">{{ $inspections->count() }} Active</span>
            </div>

            @if($inspections->isEmpty())
                <div class="text-center py-5 text-secondary">
                    <i class="bi bi-clipboard-check fs-1 d-block mb-2"></i>
                    No active field inspections assigned.
                </div>
            @else
                <div class="list-group list-group-flush">
                    @foreach($inspections as $inspection)
                        <div class="list-group-item px-0 py-3">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div>
                                    <div class="fw-semibold">{{ $inspection->reference_code }} — {{ $inspection->incident?->title ?? 'Infrastructure Inspection' }}</div>
                                    <div class="small text-secondary">
                                        Asset: {{ $inspection->asset?->asset_code ?? 'Unlinked' }} |
                                        Address: {{ $inspection->incident?->address ?? 'N/A' }}
                                    </div>
                                </div>
                                <span class="badge bg-info-subtle text-info border border-info-subtle text-uppercase">{{ str_replace('_', ' ', $inspection->status) }}</span>
                            </div>
                            <div class="mt-2">
                                <button type="button"
                                    class="btn btn-sm btn-outline-secondary select-inspection-btn"
                                    data-inspection-id="{{ $inspection->id }}"
                                    data-reference="{{ $inspection->reference_code }}">
                                    <i class="bi bi-pencil-square me-1"></i> Queue Offline Findings
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <div class="col-lg-5">
        <div class="cf-card p-4 mb-4">
            <h2 class="h5 fw-bold mb-3">Queue Offline Inspection Findings</h2>
            <form id="offline-inspection-form">
                <div class="mb-3">
                    <label for="offline-inspection-id" class="form-label small fw-semibold">Inspection ID</label>
                    <input type="number" id="offline-inspection-id" class="form-control" required placeholder="Select an inspection on the left">
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label for="offline-condition" class="form-label small fw-semibold">Observed Condition</label>
                        <select id="offline-condition" class="form-select" required>
                            <option value="fair">Fair</option>
                            <option value="poor">Poor</option>
                            <option value="critical">Critical</option>
                            <option value="good">Good</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label for="offline-severity" class="form-label small fw-semibold">Damage Severity</label>
                        <select id="offline-severity" class="form-select" required>
                            <option value="moderate">Moderate</option>
                            <option value="high">High</option>
                            <option value="critical">Critical</option>
                            <option value="low">Low</option>
                        </select>
                    </div>
                </div>
                <div class="mb-3">
                    <label for="offline-safety" class="form-label small fw-semibold">Safety Assessment</label>
                    <select id="offline-safety" class="form-select" required>
                        <option value="caution_required">Caution Required</option>
                        <option value="hazardous">Hazardous</option>
                        <option value="unsafe_close_immediately">Unsafe — Close Immediately</option>
                        <option value="safe">Safe</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label for="offline-description" class="form-label small fw-semibold">Field Notes</label>
                    <textarea id="offline-description" class="form-control" rows="3" required minlength="10" placeholder="Enter detailed field observations..."></textarea>
                </div>
                <div class="mb-3">
                    <label for="offline-action" class="form-label small fw-semibold">Recommended Action</label>
                    <input type="text" id="offline-action" class="form-control" required placeholder="e.g. Immediate resurfacing and barrier placement">
                </div>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <small class="text-secondary" id="offline-gps-status">GPS: Not captured</small>
                    <button type="button" id="capture-gps-btn" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-geo-alt me-1"></i> Capture GPS
                    </button>
                </div>
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-hdd-stack me-1"></i> Save to Offline Queue
                </button>
            </form>
        </div>

        <div class="cf-card p-4">
            <h2 class="h6 fw-bold mb-3">Recent Server Sync Log</h2>
            @if($recentSyncs->isEmpty())
                <p class="small text-secondary mb-0">No offline operations synchronized yet.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Operation</th>
                                <th>Status</th>
                                <th>Time</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($recentSyncs as $sync)
                                <tr>
                                    <td class="small">{{ $sync->operation_type }} #{{ $sync->entity_id }}</td>
                                    <td>
                                        <span class="badge {{ $sync->status === 'synced' ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">
                                            {{ $sync->status }}
                                        </span>
                                    </td>
                                    <td class="small text-secondary">{{ $sync->server_ack_at?->diffForHumans() ?? $sync->created_at->diffForHumans() }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/pwa-field.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', async () => {
    const badge = document.getElementById('pwa-connection-badge');
    const pendingEl = document.getElementById('pwa-pending-count');
    const feedback = document.getElementById('pwa-feedback');
    const gpsStatus = document.getElementById('offline-gps-status');
    let coords = { lat: null, lng: null };

    const updateNetworkUI = () => {
        if (navigator.onLine) {
            badge.className = 'badge bg-success-subtle text-success border border-success-subtle px-3 py-2';
            badge.textContent = 'Online';
        } else {
            badge.className = 'badge bg-warning-subtle text-warning border border-warning-subtle px-3 py-2';
            badge.textContent = 'Offline Mode';
        }
    };
    window.addEventListener('online', updateNetworkUI);
    window.addEventListener('offline', updateNetworkUI);
    updateNetworkUI();

    const refreshCount = async () => {
        if (!window.CivicFlowPWA) return;
        const ops = await window.CivicFlowPWA.getPendingOperations();
        pendingEl.textContent = ops.length;
    };
    await refreshCount();

    document.querySelectorAll('.select-inspection-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            document.getElementById('offline-inspection-id').value = btn.dataset.inspectionId;
        });
    });

    document.getElementById('capture-gps-btn').addEventListener('click', () => {
        if (!navigator.geolocation) {
            gpsStatus.textContent = 'GPS unavailable in this browser';
            return;
        }
        gpsStatus.textContent = 'Acquiring GPS...';
        navigator.geolocation.getCurrentPosition(
            (pos) => {
                coords.lat = pos.coords.latitude.toFixed(7);
                coords.lng = pos.coords.longitude.toFixed(7);
                gpsStatus.textContent = `GPS: ${coords.lat}, ${coords.lng}`;
            },
            () => { gpsStatus.textContent = 'GPS permission denied or unavailable'; }
        );
    });

    document.getElementById('offline-inspection-form').addEventListener('submit', async (e) => {
        e.preventDefault();
        const op = {
            operation_type: 'inspection_submit',
            entity_type: 'inspection',
            entity_id: Number(document.getElementById('offline-inspection-id').value),
            payload: {
                observed_condition: document.getElementById('offline-condition').value,
                damage_severity: document.getElementById('offline-severity').value,
                safety_assessment: document.getElementById('offline-safety').value,
                description: document.getElementById('offline-description').value,
                recommended_action: document.getElementById('offline-action').value,
                latitude: coords.lat,
                longitude: coords.lng,
            }
        };
        await window.CivicFlowPWA.queueOperation(op);
        await refreshCount();
        feedback.className = 'alert alert-info mb-4';
        feedback.textContent = 'Inspection findings saved to local IndexedDB offline queue.';
        e.target.reset();
    });

    document.getElementById('pwa-cache-btn').addEventListener('click', async () => {
        const res = await fetch('{{ route('operations.pwa.tasks') }}');
        const data = await res.json();
        localStorage.setItem('civicflow_cached_tasks', JSON.stringify(data));
        feedback.className = 'alert alert-success mb-4';
        feedback.textContent = `Cached ${data.tasks.length} assigned inspections for offline access.`;
    });

    document.getElementById('pwa-sync-btn').addEventListener('click', async () => {
        const result = await window.CivicFlowPWA.syncAllPending(
            '{{ route('operations.pwa.sync') }}',
            document.querySelector('meta[name="csrf-token"]').content
        );
        await refreshCount();
        feedback.className = 'alert alert-success mb-4';
        feedback.textContent = `Synchronized ${result.synced ?? 0} queued operations.`;
    });
});
</script>
@endpush
