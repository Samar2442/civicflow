<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>CIVICFLOW — Kolkata Metropolitan Smart Infrastructure Intelligence</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <link rel="stylesheet" href="{{ asset('css/design-system/app.css') }}">
    <style>
        html { scroll-behavior: smooth; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: #F7FAF8; color: #15231D; }
        .cf-landing-nav {
            position: sticky; top: 0; z-index: 1030;
            background: rgba(255, 255, 255, 0.88);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid #E5ECE8;
        }
        .cf-hero-surface {
            background: linear-gradient(135deg, #073D2B 0%, #087F5B 55%, #174A91 100%);
            color: #FFFFFF;
        }
        .cf-stat-tile {
            background: #FFFFFF; border: 1px solid #E5ECE8; border-radius: 18px;
            padding: 1.25rem; transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .cf-stat-tile:hover { transform: translateY(-2px); box-shadow: 0 12px 28px rgba(7, 61, 43, 0.08); }
        .cf-stage-card {
            background: #FFFFFF; border: 1px solid #E5ECE8; border-radius: 18px; padding: 1.35rem; height: 100%;
        }
        #kma-gis-map { height: 500px; width: 100%; border-radius: 16px; }
        .cf-chart-box { height: 260px; position: relative; }
    </style>
</head>
<body>

{{-- 3.1 Premium Sticky Navigation --}}
<nav class="cf-landing-nav navbar navbar-expand-lg py-2" aria-label="Primary navigation">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="#hero">
            <span class="d-inline-flex align-items-center justify-content-center rounded-3 text-white fw-bold" style="width:36px;height:36px;background:linear-gradient(135deg,#087F5B,#2563EB);">CF</span>
            <span>
                <span class="fw-bold d-block lh-1 text-dark">CIVICFLOW</span>
                <span class="text-secondary" style="font-size:0.68rem;">Smart Infrastructure Intelligence</span>
            </span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#landingNav" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="landingNav">
            <ul class="navbar-nav mx-auto gap-lg-2 small fw-semibold">
                <li class="nav-item"><a class="nav-link" href="#hero">Home</a></li>
                <li class="nav-item"><a class="nav-link" href="#how-it-works">Platform</a></li>
                <li class="nav-item"><a class="nav-link" href="#accountability">Solutions</a></li>
                <li class="nav-item"><a class="nav-link" href="#infrastructure">Infrastructure</a></li>
                <li class="nav-item"><a class="nav-link" href="#municipalities">Municipalities</a></li>
                <li class="nav-item"><a class="nav-link" href="#analytics">Insights</a></li>
                <li class="nav-item"><a class="nav-link" href="#footer">About</a></li>
            </ul>
            <div class="d-flex flex-wrap gap-2 mt-2 mt-lg-0">
                <a href="{{ route('register') }}" class="btn btn-outline-success btn-sm">Citizen Portal</a>
                @auth
                    <a href="{{ route('dashboard') }}" class="btn btn-primary btn-sm">Open Workspace</a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-outline-primary btn-sm">Municipal Login</a>
                    <a href="#gis-explorer" class="btn btn-primary btn-sm">Get Started</a>
                @endauth
            </div>
        </div>
    </div>
</nav>

{{-- 3.2 Hero Section — Kolkata Infrastructure Intelligence --}}
<section id="hero" class="cf-hero-surface py-5">
    <div class="container py-lg-4">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <div class="d-inline-flex align-items-center gap-2 px-3 py-1 rounded-pill mb-3 small" style="background:rgba(255,255,255,0.14);border:1px solid rgba(255,255,255,0.25);">
                    <i class="bi bi-geo-alt-fill"></i> Kolkata Metropolitan Area (KMA), West Bengal
                </div>
                <h1 class="display-5 fw-bold text-white mb-3" style="letter-spacing:-0.03em;">
                    Building a Smarter, Safer and More Accountable Kolkata.
                </h1>
                <p class="lead mb-4" style="color:rgba(255,255,255,0.88);font-size:1.04rem;">
                    CIVICFLOW connects citizens, municipal authorities, field officers and infrastructure teams through one intelligent platform for reporting, monitoring, maintaining and improving public infrastructure.
                </p>
                <div class="d-flex flex-wrap gap-3 mb-4">
                    <a href="#gis-explorer" class="btn btn-light btn-lg px-4 fw-semibold text-dark">
                        <i class="bi bi-compass me-1"></i> Explore Live Infrastructure
                    </a>
                    <a href="{{ auth()->check() ? route('citizen.incidents.create') : route('register') }}" class="btn btn-outline-light btn-lg px-4">
                        <i class="bi bi-megaphone me-1"></i> Report an Issue
                    </a>
                </div>
                <div class="d-flex flex-wrap gap-3 small" style="color:rgba(255,255,255,0.82);">
                    <span><i class="bi bi-check2-circle me-1"></i> Designed for KMA</span>
                    <span><i class="bi bi-check2-circle me-1"></i> Citizen-centric management</span>
                    <span><i class="bi bi-check2-circle me-1"></i> Transparent accountability</span>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card border-0 shadow-lg p-2 rounded-4 bg-white">
                    <div id="civic-hero-3d" style="height:400px;width:100%;border-radius:14px;background:#FAFCFB;" aria-label="Kolkata-inspired 3D smart infrastructure visualization">
                        <div class="d-flex align-items-center justify-content-center h-100 small text-secondary">
                            Initializing Kolkata 3D Infrastructure Scene...
                        </div>
                    </div>
                    <div class="px-2 pt-2 d-flex justify-content-between align-items-center small text-secondary">
                        <span>Conceptual Architectural Twin · Howrah Bridge &amp; Hooghly Corridor</span>
                        <span class="badge bg-light text-dark border">Three.js WebGL</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- 3.3 Live Metropolitan Overview --}}
<section id="overview" class="py-5">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <div>
                <h2 class="h3 fw-bold mb-1">Live Metropolitan Overview</h2>
                <p class="text-secondary mb-0">Real-time operational telemetry aggregated from CIVICFLOW municipal records.</p>
            </div>
            @if($overview['has_demo_data'])
                <span class="badge bg-warning-subtle text-dark border border-warning-subtle px-3 py-2">
                    <i class="bi bi-info-circle me-1"></i> DEMO ENVIRONMENT — SYNTHETIC DATA
                </span>
            @endif
        </div>

        <div class="row g-3">
            <div class="col-6 col-lg-3">
                <div class="cf-stat-tile">
                    <div class="small text-secondary mb-1">Urban Local Bodies Covered</div>
                    <div class="h2 fw-bold text-success mb-0" data-countup="{{ $overview['ulbs_covered'] }}">{{ $overview['ulbs_covered'] }}</div>
                    <div class="small text-secondary mt-1">{{ $overview['verified_ulbs'] }} verified · {{ $overview['synthetic_ulbs'] }} synthetic</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="cf-stat-tile">
                    <div class="small text-secondary mb-1">Registered Citizens</div>
                    <div class="h2 fw-bold text-primary mb-0" data-countup="{{ $overview['registered_citizens'] }}">{{ $overview['registered_citizens'] }}</div>
                    <div class="small text-secondary mt-1">Verified civic reporters</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="cf-stat-tile">
                    <div class="small text-secondary mb-1">Infrastructure Assets</div>
                    <div class="h2 fw-bold mb-0" data-countup="{{ $overview['infrastructure_assets'] }}">{{ $overview['infrastructure_assets'] }}</div>
                    <div class="small text-secondary mt-1">Health Index: {{ $overview['infrastructure_health_index'] }}%</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="cf-stat-tile">
                    <div class="small text-secondary mb-1">Reported Incidents</div>
                    <div class="h2 fw-bold mb-0" data-countup="{{ $overview['reported_incidents'] }}">{{ $overview['reported_incidents'] }}</div>
                    <div class="small text-secondary mt-1">{{ $overview['resolved_incidents'] }} resolved ({{ $overview['resolution_rate'] }}%)</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="cf-stat-tile">
                    <div class="small text-secondary mb-1">Resolved Incidents</div>
                    <div class="h2 fw-bold text-success mb-0" data-countup="{{ $overview['resolved_incidents'] }}">{{ $overview['resolved_incidents'] }}</div>
                    <div class="small text-secondary mt-1">Verified municipal closures</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="cf-stat-tile">
                    <div class="small text-secondary mb-1">Active Emergency Alerts</div>
                    <div class="h2 fw-bold text-danger mb-0" data-countup="{{ $overview['active_emergency_alerts'] }}">{{ $overview['active_emergency_alerts'] }}</div>
                    <div class="small text-secondary mt-1"><a href="{{ route('alerts.public') }}" class="text-decoration-none">View public board</a></div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="cf-stat-tile">
                    <div class="small text-secondary mb-1">SLA Compliance</div>
                    <div class="h2 fw-bold text-primary mb-0" data-countup="{{ $overview['sla_compliance_rate'] }}" data-decimals="1" data-suffix="%">{{ $overview['sla_compliance_rate'] }}%</div>
                    <div class="small text-secondary mt-1">Automated Redis escalation engine</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="cf-stat-tile">
                    <div class="small text-secondary mb-1">Infrastructure Health Index</div>
                    <div class="h2 fw-bold text-success mb-0" data-countup="{{ $overview['infrastructure_health_index'] }}" data-decimals="1" data-suffix="%">{{ $overview['infrastructure_health_index'] }}%</div>
                    <div class="small text-secondary mt-1">Excellent &amp; Good condition share</div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- 3.4 How CIVICFLOW Works --}}
<section id="how-it-works" class="py-5 bg-white border-top border-bottom">
    <div class="container">
        <div class="text-center mb-4">
            <h2 class="h3 fw-bold mb-1">How CIVICFLOW Works</h2>
            <p class="text-secondary mb-0">Six audited stages connecting citizens, municipal departments, field officers, and contractors.</p>
        </div>
        <div class="row g-3">
            @php
                $stages = [
                    ['1', 'bi-phone', 'Citizen Reports an Issue', 'GPS-pinned complaint intake with photo/video evidence and unique CVF reference.'],
                    ['2', 'bi-intersect', 'Intelligent Validation', 'Multi-signal duplicate detection (GPS, category, text, perceptual image hash).'],
                    ['3', 'bi-speedometer2', 'Risk Assessment', 'Explainable 6-factor scoring prioritizing safety, public impact, and asset vulnerability.'],
                    ['4', 'bi-building-check', 'Municipal Assignment', 'Ward-scoped routing to the responsible ULB department with automated SLA deadlines.'],
                    ['5', 'bi-tools', 'Field Inspection & Repair', 'Offline-first officer inspection, budget-backed work order, and contractor repair evidence.'],
                    ['6', 'bi-patch-check', 'Public Verification & Closure', 'Officer verification + community repair feedback before final audited closure.'],
                ];
            @endphp
            @foreach($stages as [$num, $icon, $title, $desc])
                <div class="col-md-6 col-lg-4">
                    <div class="cf-stage-card">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <span class="badge rounded-pill bg-success-subtle text-success">{{ $num }}</span>
                            <i class="bi {{ $icon }} text-primary fs-5"></i>
                            <h6 class="fw-bold mb-0">{{ $title }}</h6>
                        </div>
                        <p class="small text-secondary mb-0">{{ $desc }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- 3.5 Infrastructure Intelligence --}}
<section id="infrastructure" class="py-5">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <div>
                <h2 class="h3 fw-bold mb-1">Infrastructure Intelligence</h2>
                <p class="text-secondary mb-0">Live asset registry distribution across municipal categories.</p>
            </div>
            <a href="{{ route('assets.index') }}" class="btn btn-outline-primary btn-sm">Open Full Registry</a>
        </div>
        <div class="row g-3">
            @forelse($categories as $cat)
                <div class="col-6 col-md-4 col-lg-3">
                    <a href="{{ route('assets.index', ['category_id' => $cat->id]) }}" class="text-decoration-none text-dark">
                        <div class="cf-stat-tile h-100">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge bg-success-subtle text-success">{{ $cat->assets_count }} Assets</span>
                                <i class="bi bi-arrow-up-right text-secondary"></i>
                            </div>
                            <h6 class="fw-bold mb-1">{{ $cat->name }}</h6>
                            <p class="small text-secondary mb-0">{{ \Illuminate\Support\Str::limit($cat->description ?? 'Municipal infrastructure category', 65) }}</p>
                        </div>
                    </a>
                </div>
            @empty
                <div class="col-12"><div class="cf-stat-tile text-center text-secondary">No infrastructure categories registered yet.</div></div>
            @endforelse
        </div>
    </div>
</section>

{{-- 3.6 Kolkata Metropolitan GIS Explorer --}}
<section id="gis-explorer" class="py-5 bg-white border-top border-bottom">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h2 class="h3 fw-bold mb-1">Kolkata Metropolitan GIS Explorer</h2>
                <p class="text-secondary mb-0">Interactive Leaflet explorer with synthetic demonstration coordinates and approximate ULB coverage nodes (not official boundary polygons).</p>
            </div>
        </div>

        <div class="cf-stat-tile mb-3">
            <div class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">District</label>
                    <select id="gis-district" class="form-select form-select-sm">
                        <option value="">All KMA Districts</option>
                        @foreach($districts as $dist)
                            <option value="{{ $dist }}">{{ $dist }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Infrastructure Category</label>
                    <select id="gis-category" class="form-select form-select-sm">
                        <option value="">All Categories</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold mb-1">Incident Severity</label>
                    <select id="gis-severity" class="form-select form-select-sm">
                        <option value="">All Severities</option>
                        <option value="critical">Critical</option>
                        <option value="very_high">Very High</option>
                        <option value="high">High</option>
                        <option value="moderate">Moderate</option>
                        <option value="low">Low</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <div class="d-flex flex-wrap gap-2 small">
                        <label><input type="checkbox" class="form-check-input me-1 kma-layer-toggle" data-layer="assets" checked> Infrastructure</label>
                        <label><input type="checkbox" class="form-check-input me-1 kma-layer-toggle" data-layer="incidents" checked> Incidents</label>
                        <label><input type="checkbox" class="form-check-input me-1 kma-layer-toggle" data-layer="risk" checked> Risk Zones</label>
                        <label><input type="checkbox" class="form-check-input me-1 kma-layer-toggle" data-layer="alerts" checked> Alerts</label>
                        <label><input type="checkbox" class="form-check-input me-1 kma-layer-toggle" data-layer="ulbs" checked> ULB Coverage</label>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-lg-9">
                <div id="kma-gis-map"></div>
            </div>
            <div class="col-lg-3">
                <div class="cf-stat-tile h-100">
                    <h6 class="fw-bold mb-2">Selected GIS Feature</h6>
                    <div id="kma-gis-detail" class="small text-secondary">
                        Click any asset, incident, alert, or ULB coverage node on the map to inspect details.
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- 3.7 Metropolitan Performance Analytics --}}
<section id="analytics" class="py-5">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <div>
                <h2 class="h3 fw-bold mb-1">Metropolitan Performance Analytics</h2>
                <p class="text-secondary mb-0">Live database-backed resolution trends, risk distribution, and budget utilization.</p>
            </div>
            <div class="btn-group btn-group-sm" role="group" aria-label="Analytics date range">
                <button type="button" class="btn btn-outline-secondary kma-range-btn" data-range="7d">Last 7 Days</button>
                <button type="button" class="btn btn-outline-secondary kma-range-btn" data-range="30d">Last 30 Days</button>
                <button type="button" class="btn btn-primary active kma-range-btn" data-range="90d">Last 90 Days</button>
                <button type="button" class="btn btn-outline-secondary kma-range-btn" data-range="year">This Year</button>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-lg-5">
                <div class="cf-stat-tile h-100">
                    <h6 class="fw-bold mb-3">Incident Resolution Trends</h6>
                    <div class="cf-chart-box"><canvas id="kma-trend-chart"></canvas></div>
                </div>
            </div>
            <div class="col-lg-3">
                <div class="cf-stat-tile h-100">
                    <h6 class="fw-bold mb-3">Risk Distribution</h6>
                    <div class="cf-chart-box"><canvas id="kma-risk-chart"></canvas></div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="cf-stat-tile h-100">
                    <h6 class="fw-bold mb-3">Department Performance</h6>
                    <div class="cf-chart-box"><canvas id="kma-dept-chart"></canvas></div>
                </div>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-md-4">
                <div class="cf-stat-tile">
                    <div class="small text-secondary">Budget Utilization</div>
                    <div class="h4 fw-bold text-primary mb-0">{{ $analytics['budget_utilization']['utilization_pct'] }}%</div>
                    <div class="small text-secondary">Reconciled across approved municipal budgets</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="cf-stat-tile">
                    <div class="small text-secondary">Verified Contractors</div>
                    <div class="h4 fw-bold text-success mb-0">{{ $analytics['contractor_count'] }}</div>
                    <div class="small text-secondary">Accountable work-order execution partners</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="cf-stat-tile">
                    <div class="small text-secondary">Citizen Participation</div>
                    <div class="h4 fw-bold mb-0">{{ $analytics['community_verifications'] }} Verifications</div>
                    <div class="small text-secondary">Community repair checks recorded</div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- 3.8 Citizen Participation Section --}}
<section class="py-5 bg-white border-top border-bottom">
    <div class="container">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <span class="badge bg-success-subtle text-success mb-2">Citizen Participation</span>
                <h2 class="h3 fw-bold mb-2">Your City. Your Voice. Your Infrastructure.</h2>
                <p class="text-secondary mb-3">Report civic problems with GPS pins, upload photographic evidence, track complaint reference numbers, verify completed repairs, and receive official emergency alerts.</p>
                <a href="{{ auth()->check() ? route('citizen.incidents.create') : route('register') }}" class="btn btn-success">
                    <i class="bi bi-plus-circle me-1"></i> Report an Infrastructure Issue
                </a>
            </div>
            <div class="col-lg-5">
                <div class="row g-2 small">
                    <div class="col-6"><div class="cf-stat-tile"><i class="bi bi-camera text-primary me-1"></i> Upload Evidence</div></div>
                    <div class="col-6"><div class="cf-stat-tile"><i class="bi bi-search text-success me-1"></i> Track CVF Status</div></div>
                    <div class="col-6"><div class="cf-stat-tile"><i class="bi bi-patch-check text-primary me-1"></i> Verify Repairs</div></div>
                    <div class="col-6"><div class="cf-stat-tile"><i class="bi bi-broadcast text-danger me-1"></i> Emergency Alerts</div></div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- 3.9 Municipal Network Section --}}
<section id="municipalities" class="py-5">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h2 class="h3 fw-bold mb-1">Participating Urban Local Bodies (KMA)</h2>
                <p class="text-secondary mb-0">Searchable directory distinguishing official KMA local bodies from synthetic demonstration placeholders.</p>
            </div>
        </div>

        <div class="cf-stat-tile mb-3">
            <div class="row g-2">
                <div class="col-md-5">
                    <input type="search" id="dir-search" class="form-control form-control-sm" placeholder="Search municipality name, code, or district...">
                </div>
                <div class="col-md-3">
                    <select id="dir-district" class="form-select form-select-sm">
                        <option value="">All Districts</option>
                        @foreach($districts as $dist)
                            <option value="{{ $dist }}">{{ $dist }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <select id="dir-type" class="form-select form-select-sm">
                        <option value="">All Local Body Types</option>
                        <option value="Municipal Corporation">Municipal Corporation</option>
                        <option value="Municipality">Municipality</option>
                        <option value="Notified Area Authority">Notified Area Authority</option>
                        <option value="Synthetic Demo Local Body">Synthetic Demo Local Body</option>
                    </select>
                </div>
            </div>
        </div>

        <div id="kma-directory-grid" class="row g-3">
            @foreach($municipalities as $m)
                @php
                    $isVerified = $m->verification_status === 'official_verified';
                    $health = $m->assets_count > 0 ? round(($m->healthy_assets_count / $m->assets_count) * 100) : 0;
                @endphp
                <div class="col-md-6 col-lg-4">
                    <div class="cf-stat-tile h-100">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <span class="small fw-semibold text-primary">{{ $m->district ?? 'KMA' }}</span>
                            @if($isVerified)
                                <span class="badge bg-success-subtle text-success border border-success-subtle">Official Verified</span>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary border">Synthetic Demo</span>
                            @endif
                        </div>
                        <h6 class="fw-bold mb-1">{{ $m->name }}</h6>
                        <div class="small text-secondary mb-3">{{ $m->local_body_type ?? 'ULB' }} · {{ $m->verified_ward_count ?? '—' }} Wards</div>
                        <div class="row g-2 text-center border-top pt-2 small">
                            <div class="col-3"><div class="fw-bold">{{ $m->assets_count }}</div><div class="text-secondary">Assets</div></div>
                            <div class="col-3"><div class="fw-bold text-warning">{{ $m->active_incidents_count }}</div><div class="text-secondary">Active</div></div>
                            <div class="col-3"><div class="fw-bold text-success">{{ $m->resolved_incidents_count }}</div><div class="text-secondary">Resolved</div></div>
                            <div class="col-3"><div class="fw-bold text-primary">{{ $health }}%</div><div class="text-secondary">Health</div></div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- 3.10 Transparency & 3.11 Emergency Intelligence --}}
<section id="accountability" class="py-5 bg-white border-top">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-6">
                <h2 class="h4 fw-bold mb-3">Transparency &amp; Accountability</h2>
                <div class="row g-3 small">
                    <div class="col-6"><div class="cf-stat-tile"><strong>Public Incident Tracking</strong><div class="text-secondary mt-1">Status timeline without exposing citizen PII.</div></div></div>
                    <div class="col-6"><div class="cf-stat-tile"><strong>Evidence Verification</strong><div class="text-secondary mt-1">Before/after contractor repair validation.</div></div></div>
                    <div class="col-6"><div class="cf-stat-tile"><strong>SLA Monitoring</strong><div class="text-secondary mt-1">Automated response &amp; resolution tracking.</div></div></div>
                    <div class="col-6"><div class="cf-stat-tile"><strong>Financial Ledger</strong><div class="text-secondary mt-1"><a href="{{ route('public.transparency') }}" class="text-decoration-none">View public expenditure summary</a></div></div></div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h4 fw-bold mb-0">Emergency Intelligence</h2>
                    <a href="{{ route('alerts.public') }}" class="btn btn-outline-danger btn-sm">All Alerts</a>
                </div>
                @forelse($alerts->take(3) as $alert)
                    <div class="cf-stat-tile mb-2">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="badge bg-danger-subtle text-danger text-uppercase">{{ $alert->severity }}</span>
                            <span class="small text-secondary">{{ $alert->reference_code }} · {{ $alert->published_at?->diffForHumans() }}</span>
                        </div>
                        <div class="fw-bold small">{{ $alert->title }}</div>
                        <div class="small text-secondary">{{ $alert->municipality?->name }} — {{ \Illuminate\Support\Str::limit($alert->instructions, 100) }}</div>
                    </div>
                @empty
                    <div class="cf-stat-tile text-secondary small">No active emergency alerts.</div>
                @endforelse
            </div>
        </div>
    </div>
</section>

{{-- 3.12 Final CTA --}}
<section class="cf-hero-surface py-5">
    <div class="container text-center py-3">
        <h2 class="h2 fw-bold text-white mb-2">Let's Make Kolkata's Infrastructure More Reliable.</h2>
        <p class="mb-4" style="color:rgba(255,255,255,0.85);">Join citizens, field officers, and municipal leaders building transparent civic infrastructure.</p>
        <div class="d-flex justify-content-center flex-wrap gap-3">
            <a href="{{ route('register') }}" class="btn btn-light btn-lg fw-semibold text-dark px-4">Join as a Citizen</a>
            <a href="{{ route('login') }}" class="btn btn-outline-light btn-lg px-4">Explore Municipal Dashboard</a>
        </div>
    </div>
</section>

{{-- 3.13 Premium Footer --}}
<footer id="footer" class="py-4 bg-white border-top small text-secondary">
    <div class="container">
        <div class="row g-3 align-items-center mb-3">
            <div class="col-md-6">
                <strong class="text-dark">CIVICFLOW</strong> — Intelligent Public Infrastructure Management &amp; Accountability Platform
            </div>
            <div class="col-md-6 text-md-end d-flex flex-wrap justify-content-md-end gap-3">
                <a href="#how-it-works" class="text-decoration-none text-secondary">Platform</a>
                <a href="#infrastructure" class="text-decoration-none text-secondary">Infrastructure</a>
                <a href="#municipalities" class="text-decoration-none text-secondary">Municipalities</a>
                <a href="{{ route('public.transparency') }}" class="text-decoration-none text-secondary">Transparency</a>
                <a href="{{ route('alerts.public') }}" class="text-decoration-none text-secondary">Emergency Info</a>
            </div>
        </div>
        <div class="border-top pt-3">
            CIVICFLOW is an infrastructure management and accountability platform demonstration. Displayed synthetic data does not represent official government statistics.
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script type="module">
    import { initCivicHero } from @json(asset('js/three/civic-hero.js'));
    initCivicHero('civic-hero-3d');
</script>
<script src="{{ asset('js/landing-kolkata.js') }}"></script>
</body>
</html>
