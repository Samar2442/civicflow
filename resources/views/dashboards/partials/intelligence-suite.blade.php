{{-- Emerald x Blue Main Intelligence Hero --}}
<section class="cf-intelligence-hero mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <span class="cf-hero-pill">
            <i class="bi bi-cpu"></i> Real-Time Infrastructure Intelligence
        </span>
        <div class="d-flex flex-wrap gap-2 small">
            <span class="cf-hero-pill">{{ $assetsCount }} Assets</span>
            <span class="cf-hero-pill">{{ $activeIncidentsCount }} Active</span>
            <span class="cf-hero-pill">{{ $resolvedIncidentsCount }} Resolved</span>
        </div>
    </div>

    <div class="row align-items-center g-4">
        {{-- Left Intelligence Metrics --}}
        <div class="col-lg-4">
            <div class="row g-2">
                <div class="col-6">
                    <div class="cf-side-stat">
                        <div class="cf-side-stat-label">Reported Issues</div>
                        <div class="cf-side-stat-value" data-count-to="{{ $incidentsCount }}">{{ $incidentsCount }}</div>
                    </div>
                </div>
                <div class="col-6">
                    <div class="cf-side-stat">
                        <div class="cf-side-stat-label">Active Incidents</div>
                        <div class="cf-side-stat-value" data-count-to="{{ $activeIncidentsCount }}">{{ $activeIncidentsCount }}</div>
                    </div>
                </div>
                <div class="col-6">
                    <div class="cf-side-stat">
                        <div class="cf-side-stat-label">Citizen Reporters</div>
                        <div class="cf-side-stat-value" data-count-to="{{ $citizenReportersCount }}">{{ $citizenReportersCount }}</div>
                    </div>
                </div>
                <div class="col-6">
                    <div class="cf-side-stat">
                        <div class="cf-side-stat-label">Pending Inspections</div>
                        <div class="cf-side-stat-value" data-count-to="{{ $pendingInspectionsCount }}">{{ $pendingInspectionsCount }}</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Central Circular Health Gauge --}}
        <div class="col-lg-4 text-center">
            <x-cf-health-gauge
                :percentage="$healthIndex"
                label="Infrastructure Health Index"
                :subtitle="$assetsCount > 0 ? $operationalAssetsCount . ' operational / ' . $criticalAssetsCount . ' critical' : 'No assets registered yet'"
            />
        </div>

        {{-- Right Intelligence Metrics --}}
        <div class="col-lg-4">
            <div class="row g-2">
                <div class="col-6">
                    <div class="cf-side-stat">
                        <div class="cf-side-stat-label">Critical Risk Assets</div>
                        <div class="cf-side-stat-value" data-count-to="{{ $criticalAssetsCount }}">{{ $criticalAssetsCount }}</div>
                    </div>
                </div>
                <div class="col-6">
                    <div class="cf-side-stat">
                        <div class="cf-side-stat-label">Avg Resolution</div>
                        <div class="cf-side-stat-value">{{ $avgResolutionHours !== null ? $avgResolutionHours . 'h' : 'N/A' }}</div>
                    </div>
                </div>
                <div class="col-6">
                    <div class="cf-side-stat">
                        <div class="cf-side-stat-label">SLA Compliance</div>
                        <div class="cf-side-stat-value">{{ $slaCompliance }}%</div>
                    </div>
                </div>
                <div class="col-6">
                    <div class="cf-side-stat">
                        <div class="cf-side-stat-label">Contractor Score</div>
                        <div class="cf-side-stat-value">{{ $avgContractorScore !== null ? $avgContractorScore . '%' : 'N/A' }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- 8 Floating White Analytics Cards (A - H) --}}
<div class="row g-4 mb-4">
    {{-- Card A: Infrastructure Overview --}}
    <div class="col-md-6 col-xl-3">
        <div class="cf-analytics-card">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="cf-section-title mb-0">Infrastructure Overview</h6>
                <span class="cf-icon-box" style="background:var(--cf-emerald-soft);color:var(--cf-emerald);"><i class="bi bi-hdd-stack"></i></span>
            </div>
            <div class="cf-metric-value mb-2">{{ $assetsCount }}</div>
            <div class="small cf-text-slate mb-3">
                {{ $operationalAssetsCount }} operational &bull; {{ $maintenanceAssetsCount }} maintenance &bull; <span class="text-danger fw-semibold">{{ $criticalAssetsCount }} critical</span>
            </div>
            @forelse($categoryBreakdown as $cat)
                <div class="d-flex justify-content-between small py-1 border-top">
                    <span class="cf-text-slate text-truncate">{{ $cat->name }}</span>
                    <strong class="cf-tabular">{{ $cat->total }}</strong>
                </div>
            @empty
                <x-cf-empty-state icon="bi-hdd-stack" title="No assets yet" message="Register assets to view category breakdown." />
            @endforelse
        </div>
    </div>

    {{-- Card B: Incident Trends --}}
    <div class="col-md-6 col-xl-3">
        <div class="cf-analytics-card">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="cf-section-title mb-0">Incident Resolution</h6>
                <span class="cf-icon-box" style="background:var(--cf-blue-soft);color:var(--cf-blue);"><i class="bi bi-graph-up"></i></span>
            </div>
            <div class="cf-metric-value mb-1">{{ $incidentsCount }}</div>
            <div class="small cf-text-slate mb-3">{{ $resolvedIncidentsCount }} resolved vs {{ $activeIncidentsCount }} active</div>
            <canvas id="cfIncidentSplitChart" height="140"></canvas>
        </div>
    </div>

    {{-- Card C: Risk Distribution (Clickable) --}}
    <div class="col-md-6 col-xl-3">
        <div class="cf-analytics-card">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="cf-section-title mb-0">Risk Distribution</h6>
                <span class="cf-icon-box" style="background:var(--cf-critical-soft);color:var(--cf-critical);"><i class="bi bi-shield-exclamation"></i></span>
            </div>
            @php
                $riskBands = [
                    'critical' => ['Critical', '#DC4444'],
                    'very_high' => ['Very High', '#EA8A35'],
                    'high' => ['High', '#D5A72E'],
                    'moderate' => ['Moderate', '#3478D4'],
                    'low' => ['Low', '#16A36A'],
                ];
                $maxRisk = max(1, (int) collect($incidentsByPriority)->max());
            @endphp
            @foreach($riskBands as $key => [$label, $color])
                @php $cnt = (int) ($incidentsByPriority[$key] ?? 0); $w = round(($cnt / $maxRisk) * 100); @endphp
                <a href="{{ route('staff.incidents.index', ['priority_level' => $key]) }}" class="text-decoration-none d-block mb-2">
                    <div class="d-flex justify-content-between small mb-1">
                        <span class="cf-text-primary fw-medium">{{ $label }}</span>
                        <span class="cf-text-slate cf-tabular">{{ $cnt }}</span>
                    </div>
                    <div class="cf-risk-bar-track">
                        <div class="cf-risk-bar-fill" style="width: {{ $w }}%; background: {{ $color }};"></div>
                    </div>
                </a>
            @endforeach
        </div>
    </div>

    {{-- Card D: SLA Performance --}}
    <div class="col-md-6 col-xl-3">
        <div class="cf-analytics-card">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="cf-section-title mb-0">SLA Performance</h6>
                <span class="cf-icon-box" style="background:var(--cf-emerald-soft);color:var(--cf-teal);"><i class="bi bi-stopwatch"></i></span>
            </div>
            <div class="cf-metric-value mb-1">{{ $slaCompliance }}%</div>
            <div class="small cf-text-slate mb-3">Compliance across {{ $totalSlaCount }} tracked incident(s)</div>
            <div class="d-flex justify-content-between small py-2 border-top"><span class="cf-text-slate">Approaching</span><strong class="text-warning cf-tabular">{{ $slaApproachingCount }}</strong></div>
            <div class="d-flex justify-content-between small py-2 border-top"><span class="cf-text-slate">Breached</span><strong class="text-danger cf-tabular">{{ $slaBreachesCount }}</strong></div>
            <div class="d-flex justify-content-between small py-2 border-top"><span class="cf-text-slate">Escalations</span><strong class="cf-tabular">{{ $escalationsCount }}</strong></div>
        </div>
    </div>

    {{-- Card E: Geographic Intelligence --}}
    <div class="col-md-6 col-xl-3">
        <div class="cf-analytics-card">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="cf-section-title mb-0">Geographic Intelligence</h6>
                <a href="{{ route('infrastructure.gis') }}" class="btn btn-sm btn-outline-primary">GIS Map</a>
            </div>
            @forelse($wardBreakdown as $wb)
                <div class="d-flex justify-content-between small py-2 border-bottom">
                    <span class="cf-text-primary">{{ $wb->name }}</span>
                    <span class="badge bg-primary-subtle text-primary cf-tabular">{{ $wb->total }}</span>
                </div>
            @empty
                <x-cf-empty-state icon="bi-geo-alt" title="No ward incidents" message="Ward distribution will appear as incidents are reported." />
            @endforelse
        </div>
    </div>

    {{-- Card F: Contractor Performance --}}
    <div class="col-md-6 col-xl-3">
        <div class="cf-analytics-card">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="cf-section-title mb-0">Contractor Accountability</h6>
                <span class="cf-icon-box" style="background:var(--cf-blue-soft);color:var(--cf-blue);"><i class="bi bi-building-gear"></i></span>
            </div>
            <div class="cf-metric-value mb-1">{{ $avgContractorScore !== null ? $avgContractorScore . '/100' : 'N/A' }}</div>
            <div class="small cf-text-slate mb-3">Average quality & timeliness scorecard</div>
            <div class="d-flex justify-content-between small py-2 border-top"><span class="cf-text-slate">Verified Contractors</span><strong class="cf-tabular">{{ $verifiedContractorsCount }}</strong></div>
            <div class="d-flex justify-content-between small py-2 border-top"><span class="cf-text-slate">Active Work Orders</span><strong class="cf-tabular">{{ $activeWorkOrdersCount }}</strong></div>
            <div class="d-flex justify-content-between small py-2 border-top"><span class="cf-text-slate">Completed Work Orders</span><strong class="text-success cf-tabular">{{ $completedWorkOrdersCount }}</strong></div>
        </div>
    </div>

    {{-- Card G: Financial Transparency --}}
    @if(auth()->user()->hasPermission('finance.view'))
        <div class="col-md-6 col-xl-3">
            <div class="cf-analytics-card">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="cf-section-title mb-0">Financial Transparency</h6>
                    <span class="cf-icon-box" style="background:var(--cf-emerald-soft);color:var(--cf-emerald);"><i class="bi bi-cash-coin"></i></span>
                </div>
                <div class="cf-metric-value mb-1">{{ $budgetUtilization }}%</div>
                <div class="small cf-text-slate mb-3">Budget utilization (FY {{ now()->year }})</div>
                <div class="d-flex justify-content-between small py-2 border-top"><span class="cf-text-slate">Approved</span><strong class="cf-tabular">${{ number_format($approvedBudgetCents / 100, 2) }}</strong></div>
                <div class="d-flex justify-content-between small py-2 border-top"><span class="cf-text-slate">Reserved + Spent</span><strong class="cf-tabular">${{ number_format(($reservedBudgetCents + $spentBudgetCents) / 100, 2) }}</strong></div>
                <div class="d-flex justify-content-between small py-2 border-top"><span class="cf-text-slate">Remaining</span><strong class="text-success cf-tabular">${{ number_format($remainingBudgetCents / 100, 2) }}</strong></div>
            </div>
        </div>
    @endif

    {{-- Card H: Citizen Engagement --}}
    <div class="col-md-6 col-xl-3">
        <div class="cf-analytics-card">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="cf-section-title mb-0">Citizen Engagement</h6>
                <span class="cf-icon-box" style="background:var(--cf-emerald-soft);color:var(--cf-low);"><i class="bi bi-people"></i></span>
            </div>
            <div class="cf-metric-value mb-1">{{ $satisfactionRate !== null ? $satisfactionRate . '%' : 'N/A' }}</div>
            <div class="small cf-text-slate mb-3">Community resolution satisfaction</div>
            <div class="d-flex justify-content-between small py-2 border-top"><span class="cf-text-slate">Reports Submitted</span><strong class="cf-tabular">{{ $incidentsCount }}</strong></div>
            <div class="d-flex justify-content-between small py-2 border-top"><span class="cf-text-slate">Unique Reporters</span><strong class="cf-tabular">{{ $citizenReportersCount }}</strong></div>
            <div class="d-flex justify-content-between small py-2 border-top"><span class="cf-text-slate">Verification Feedback</span><strong class="cf-tabular">{{ $feedbackCount }}</strong></div>
        </div>
    </div>
</div>
