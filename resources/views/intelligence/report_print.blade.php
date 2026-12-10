<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>CIVICFLOW Accountability Report</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @media print { .no-print { display: none; } }
    </style>
</head>
<body class="bg-white p-4">
<div class="container">
    <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">CIVICFLOW Municipal Accountability Report</h1>
            <p class="text-secondary mb-0">
                Municipality: {{ $municipality?->name ?? 'All Municipalities' }} |
                Generated: {{ now()->toDayDateTimeString() }}
            </p>
        </div>
        <button onclick="window.print()" class="btn btn-primary btn-sm no-print">Print / Save as PDF</button>
    </div>

    <table class="table table-bordered">
        <tbody>
            <tr><th>Infrastructure Health Index</th><td>{{ $kpis['infrastructure_health_index'] }}% ({{ $kpis['total_assets'] }} assets)</td></tr>
            <tr><th>Total Incidents</th><td>{{ $kpis['total_incidents'] }}</td></tr>
            <tr><th>Incident Resolution Rate</th><td>{{ $kpis['incident_resolution_rate'] }}%</td></tr>
            <tr><th>Critical Incident Backlog</th><td>{{ $kpis['critical_backlog'] }}</td></tr>
            <tr><th>SLA Compliance Rate</th><td>{{ $kpis['sla_compliance_rate'] }}%</td></tr>
            <tr><th>Inspection Completion Rate</th><td>{{ $kpis['inspection_completion_rate'] }}%</td></tr>
            <tr><th>Repair Recurrence Rate</th><td>{{ $kpis['repair_recurrence_rate'] }}%</td></tr>
            <tr><th>Budget Utilization Rate</th><td>{{ $kpis['budget_utilization_rate'] }}%</td></tr>
            <tr><th>Average Contractor Quality Score</th><td>{{ $kpis['avg_contractor_score'] ?? 'N/A' }}</td></tr>
            <tr><th>Citizen Satisfaction Rating</th><td>{{ $kpis['citizen_satisfaction'] ?? 'N/A' }}</td></tr>
        </tbody>
    </table>
</div>
</body>
</html>
