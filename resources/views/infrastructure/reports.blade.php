@extends('layouts.app')
@section('title', 'Asset Reports')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-0">Infrastructure Reports & Analytics</h3>
        <p class="text-muted mb-0">Live aggregated condition, operational status, and lifecycle metrics</p>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card p-3">
            <div class="text-muted small">Recorded Inspections</div>
            <div class="fs-3 fw-bold">{{ $inspectionsCount }}</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card p-3">
            <div class="text-muted small">Maintenance Records</div>
            <div class="fs-3 fw-bold">{{ $maintenanceCount }}</div>
        </div>
    </div>
    @if($canViewFinancial)
        <div class="col-md-4">
            <div class="card p-3">
                <div class="text-muted small">Total Est. Replacement Value</div>
                <div class="fs-3 fw-bold">${{ number_format((float) $totalReplacementValue, 2) }}</div>
            </div>
        </div>
    @endif
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card p-4">
            <h5 class="fw-bold mb-3">Condition Distribution</h5>
            <canvas id="conditionChart" height="220"></canvas>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card p-4">
            <h5 class="fw-bold mb-3">Operational Status Distribution</h5>
            <canvas id="statusChart" height="220"></canvas>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const conditionData = @json($conditionCounts);
    const statusData = @json($statusCounts);

    new Chart(document.getElementById('conditionChart'), {
        type: 'bar',
        data: {
            labels: Object.keys(conditionData),
            datasets: [{
                label: 'Assets',
                data: Object.values(conditionData),
                backgroundColor: '#0d6efd'
            }]
        }
    });

    new Chart(document.getElementById('statusChart'), {
        type: 'doughnut',
        data: {
            labels: Object.keys(statusData),
            datasets: [{
                data: Object.values(statusData),
                backgroundColor: ['#198754', '#0dcaf0', '#ffc107', '#fd7e14', '#dc3545', '#6c757d']
            }]
        }
    });
});
</script>
@endpush
