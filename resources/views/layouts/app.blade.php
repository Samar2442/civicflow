<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#087F5B">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <title>@yield('title', 'CIVICFLOW') — Intelligent Municipal Infrastructure</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/design-system/app.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body>
@auth
<div class="cf-app-shell">
    <div id="cf-sidebar-backdrop" class="cf-sidebar-backdrop"></div>

    <aside id="cf-sidebar" class="cf-sidebar" aria-label="Primary Navigation">
        <div class="cf-sidebar-header">
            <a href="{{ route('home') }}" class="cf-brand">
                <span class="cf-brand-mark"><i class="bi bi-layers-half"></i></span>
                <span class="cf-brand-text">CIVICFLOW</span>
            </a>
            <button type="button" id="cf-sidebar-collapse" class="btn btn-sm btn-outline-secondary d-none d-lg-inline-flex border-0" title="Collapse sidebar" aria-label="Toggle sidebar">
                <i class="bi bi-layout-sidebar"></i>
            </button>
        </div>

        <div class="cf-sidebar-body">
            <div class="cf-nav-group-title">Overview</div>
            <a class="cf-nav-link {{ request()->routeIs('dashboard*') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                <i class="bi bi-speedometer2"></i><span class="cf-nav-label">Role Console</span>
            </a>

            @if(auth()->user()->hasPermission('asset.view'))
                <div class="cf-nav-group-title">Infrastructure</div>
                <a class="cf-nav-link {{ request()->routeIs('infrastructure.dashboard') ? 'active' : '' }}" href="{{ route('infrastructure.dashboard') }}">
                    <i class="bi bi-grid-1x2"></i><span class="cf-nav-label">Infrastructure Hub</span>
                </a>
                <a class="cf-nav-link {{ request()->routeIs('assets.*') ? 'active' : '' }}" href="{{ route('assets.index') }}">
                    <i class="bi bi-hdd-stack"></i><span class="cf-nav-label">Asset Registry</span>
                </a>
                <a class="cf-nav-link {{ request()->routeIs('infrastructure.gis*') ? 'active' : '' }}" href="{{ route('infrastructure.gis') }}">
                    <i class="bi bi-map"></i><span class="cf-nav-label">GIS Digital Twin</span>
                </a>
                <a class="cf-nav-link {{ request()->routeIs('infrastructure.reports') ? 'active' : '' }}" href="{{ route('infrastructure.reports') }}">
                    <i class="bi bi-bar-chart-line"></i><span class="cf-nav-label">Asset Reports</span>
                </a>
            @endif

            @if(auth()->user()->hasPermission('incident.report') || auth()->user()->hasPermission('incident.view'))
                <div class="cf-nav-group-title">Incidents & Intelligence</div>
                @if(auth()->user()->hasPermission('incident.report'))
                    <a class="cf-nav-link {{ request()->routeIs('citizen.incidents.create') ? 'active' : '' }}" href="{{ route('citizen.incidents.create') }}">
                        <i class="bi bi-plus-circle"></i><span class="cf-nav-label">Report an Issue</span>
                    </a>
                    <a class="cf-nav-link {{ request()->routeIs('citizen.incidents.index') || request()->routeIs('citizen.incidents.show') ? 'active' : '' }}" href="{{ route('citizen.incidents.index') }}">
                        <i class="bi bi-list-check"></i><span class="cf-nav-label">My Incidents</span>
                    </a>
                @endif
                @if(auth()->user()->hasPermission('incident.view'))
                    <a class="cf-nav-link {{ request()->routeIs('staff.incidents.*') ? 'active' : '' }}" href="{{ route('staff.incidents.index') }}">
                        <i class="bi bi-inbox"></i><span class="cf-nav-label">Incident Queue</span>
                    </a>
                @endif
                @if(auth()->user()->hasPermission('incident.review_duplicates'))
                    <a class="cf-nav-link {{ request()->routeIs('staff.duplicates.*') ? 'active' : '' }}" href="{{ route('staff.duplicates.index') }}">
                        <i class="bi bi-intersect"></i><span class="cf-nav-label">Duplicate Review</span>
                    </a>
                @endif
                @if(auth()->user()->hasPermission('risk.view'))
                    <a class="cf-nav-link {{ request()->routeIs('staff.risk.*') ? 'active' : '' }}" href="{{ route('staff.risk.queue') }}">
                        <i class="bi bi-shield-exclamation"></i><span class="cf-nav-label">Risk Priority Queue</span>
                    </a>
                @endif
            @endif

            @if(auth()->user()->hasPermission('inspection.create') || auth()->user()->hasPermission('work_order.view') || auth()->user()->hasPermission('work_order.view_assigned') || auth()->user()->hasPermission('contractor.view'))
                <div class="cf-nav-group-title">Operations</div>
                @if(auth()->user()->hasPermission('inspection.create') || auth()->user()->hasPermission('inspection.review'))
                    <a class="cf-nav-link {{ request()->routeIs('operations.inspections.*') ? 'active' : '' }}" href="{{ route('operations.inspections.index') }}">
                        <i class="bi bi-clipboard2-check"></i><span class="cf-nav-label">Field Inspections</span>
                    </a>
                @endif
                @if(auth()->user()->hasPermission('work_order.view') || auth()->user()->hasPermission('work_order.view_assigned'))
                    <a class="cf-nav-link {{ request()->routeIs('operations.work-orders.*') ? 'active' : '' }}" href="{{ route('operations.work-orders.index') }}">
                        <i class="bi bi-wrench-adjustable"></i><span class="cf-nav-label">Work Orders</span>
                    </a>
                @endif
                @if(auth()->user()->hasPermission('contractor.view'))
                    <a class="cf-nav-link {{ request()->routeIs('operations.contractors.*') ? 'active' : '' }}" href="{{ route('operations.contractors.index') }}">
                        <i class="bi bi-building-gear"></i><span class="cf-nav-label">Contractors</span>
                    </a>
                @endif
            @endif

            @if(auth()->user()->hasPermission('finance.view') || auth()->user()->hasPermission('sla.view'))
                <div class="cf-nav-group-title">Finance & SLA</div>
                @if(auth()->user()->hasPermission('finance.view'))
                    <a class="cf-nav-link {{ request()->routeIs('finance.*') ? 'active' : '' }}" href="{{ route('finance.dashboard') }}">
                        <i class="bi bi-cash-stack"></i><span class="cf-nav-label">Financials & Budgets</span>
                    </a>
                @endif
                @if(auth()->user()->hasPermission('sla.view'))
                    <a class="cf-nav-link {{ request()->routeIs('sla.*') ? 'active' : '' }}" href="{{ route('sla.dashboard') }}">
                        <i class="bi bi-stopwatch"></i><span class="cf-nav-label">SLA & Escalations</span>
                    </a>
                @endif
                @if(auth()->user()->hasPermission('pwa.sync'))
                    <a class="cf-nav-link {{ request()->routeIs('operations.pwa.*') ? 'active' : '' }}" href="{{ route('operations.pwa.workspace') }}">
                        <i class="bi bi-wifi-off"></i><span class="cf-nav-label">Field PWA</span>
                    </a>
                @endif
                @if(auth()->user()->hasPermission('alert.manage'))
                    <a class="cf-nav-link {{ request()->routeIs('alerts.manage') ? 'active' : '' }}" href="{{ route('alerts.manage') }}">
                        <i class="bi bi-broadcast"></i><span class="cf-nav-label">Emergency Alerts</span>
                    </a>
                @endif
            @endif

            @if(auth()->user()->hasPermission('incident.submit_feedback'))
                <div class="cf-nav-group-title">Community</div>
                <a class="cf-nav-link {{ request()->routeIs('community.verification.*') ? 'active' : '' }}" href="{{ route('community.verification.index') }}">
                    <i class="bi bi-patch-check"></i><span class="cf-nav-label">Community Verify</span>
                </a>
                <a class="cf-nav-link {{ request()->routeIs('alerts.public') ? 'active' : '' }}" href="{{ route('alerts.public') }}">
                    <i class="bi bi-exclamation-triangle"></i><span class="cf-nav-label">Public Alerts</span>
                </a>
            @endif

            @if(auth()->user()->hasAnyPermission(['intelligence.view', 'audit.view', 'analytics.view']))
                <div class="cf-nav-group-title">Intelligence</div>
                @if(auth()->user()->hasPermission('intelligence.view'))
                    <a class="cf-nav-link {{ request()->routeIs('intelligence.predictive*') ? 'active' : '' }}" href="{{ route('intelligence.predictive') }}">
                        <i class="bi bi-cpu"></i><span class="cf-nav-label">Predictive Risk</span>
                    </a>
                    <a class="cf-nav-link {{ request()->routeIs('intelligence.allocations*') ? 'active' : '' }}" href="{{ route('intelligence.allocations') }}">
                        <i class="bi bi-diagram-3"></i><span class="cf-nav-label">Resource Alloc</span>
                    </a>
                @endif
                @if(auth()->user()->hasPermission('audit.view'))
                    <a class="cf-nav-link {{ request()->routeIs('intelligence.anomalies*') ? 'active' : '' }}" href="{{ route('intelligence.anomalies') }}">
                        <i class="bi bi-radar"></i><span class="cf-nav-label">Anomaly Flags</span>
                    </a>
                @endif
                @if(auth()->user()->hasPermission('analytics.view'))
                    <a class="cf-nav-link {{ request()->routeIs('intelligence.analytics*') ? 'active' : '' }}" href="{{ route('intelligence.analytics') }}">
                        <i class="bi bi-bar-chart-line"></i><span class="cf-nav-label">Accountability</span>
                    </a>
                @endif
            @endif

            @if(auth()->user()->requiresMfa())
                <div class="cf-nav-group-title">Security</div>
                <a class="cf-nav-link {{ request()->routeIs('mfa.*') ? 'active' : '' }}" href="{{ route('mfa.setup') }}">
                    <i class="bi bi-shield-lock"></i>
                    <span class="cf-nav-label">
                        MFA Security
                        @if(auth()->user()->mfa_enabled)
                            <span class="badge bg-success-subtle text-success ms-1">On</span>
                        @endif
                    </span>
                </a>
            @endif
        </div>
    </aside>

    <div class="cf-main-wrapper">
        <header class="cf-topbar">
            <div class="d-flex align-items-center gap-3">
                <button type="button" id="cf-mobile-toggle" class="btn btn-sm btn-outline-secondary d-lg-none" aria-label="Open menu">
                    <i class="bi bi-list"></i>
                </button>
                <nav aria-label="breadcrumb" class="d-none sm:block d-sm-block">
                    <ol class="breadcrumb mb-0 small">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none cf-text-slate">CIVICFLOW</a></li>
                        <li class="breadcrumb-item active fw-semibold cf-text-navy" aria-current="page">@yield('title', 'Workspace')</li>
                    </ol>
                </nav>
            </div>

            <div class="d-flex align-items-center gap-3">
                @if(auth()->user()->hasPermission('incident.view'))
                    <form action="{{ route('staff.incidents.index') }}" method="GET" class="cf-search-box">
                        <i class="bi bi-search"></i>
                        <input type="search" name="search" class="form-control form-control-sm" placeholder="Search incidents (CVF-...)">
                    </form>
                @endif

                {{-- Notification Center --}}
                @php $unreadNotifications = auth()->user()->unreadNotifications()->limit(5)->get(); @endphp
                <div class="dropdown">
                    <button class="btn btn-sm btn-outline-secondary position-relative" type="button" data-bs-toggle="dropdown" aria-label="Notifications">
                        <i class="bi bi-bell"></i>
                        @if($unreadNotifications->count() > 0)
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size:0.65rem;">
                                {{ $unreadNotifications->count() }}
                            </span>
                        @endif
                    </button>
                    <div class="dropdown-menu dropdown-menu-end shadow-sm border p-2" style="width: 310px;">
                        <div class="fw-semibold small px-2 py-1 border-bottom">Notifications</div>
                        @forelse($unreadNotifications as $notif)
                            <a href="{{ $notif->data['action_url'] ?? route('dashboard') }}" class="dropdown-item rounded py-2 small text-wrap">
                                <div class="fw-semibold">{{ $notif->data['title'] ?? 'Notification' }}</div>
                                <div class="cf-text-slate">{{ $notif->data['message'] ?? '' }}</div>
                            </a>
                        @empty
                            <div class="px-2 py-3 text-center small cf-text-slate">All caught up. No unread alerts.</div>
                        @endforelse
                    </div>
                </div>

                {{-- Profile Menu --}}
                <div class="dropdown">
                    <button class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown">
                        <span class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center" style="width:24px;height:24px;font-size:0.75rem;">
                            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                        </span>
                        <span class="d-none d-md-inline fw-medium">{{ auth()->user()->name }}</span>
                        @if($role = auth()->user()->primaryRoleSlug())
                            <span class="badge bg-primary-subtle text-primary d-none d-xl-inline">{{ $role->label() }}</span>
                        @endif
                    </button>
                    <div class="dropdown-menu dropdown-menu-end shadow-sm border">
                        <div class="px-3 py-2 border-bottom small">
                            <div class="fw-semibold">{{ auth()->user()->name }}</div>
                            <div class="cf-text-slate">{{ auth()->user()->email }}</div>
                        </div>
                        <a class="dropdown-item small" href="{{ route('public.transparency') }}"><i class="bi bi-globe me-2"></i>Public Transparency</a>
                        <div class="dropdown-divider"></div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="dropdown-item small text-danger"><i class="bi bi-box-arrow-right me-2"></i>Sign Out</button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main class="cf-main-content cf-animate-enter">
            @if($errors->any())
                <div class="alert alert-danger border-0 shadow-sm mb-4">
                    <ul class="mb-0 small">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if(session('recovery_codes'))
                <div class="alert alert-warning border-0 shadow-sm mb-4">
                    <h6 class="fw-bold mb-2">Save Your MFA Recovery Codes</h6>
                    <div class="d-flex flex-wrap gap-2">
                        @foreach(session('recovery_codes') as $code)
                            <code>{{ $code }}</code>
                        @endforeach
                    </div>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>
@else
<header class="bg-white border-bottom sticky-top">
    <div class="container py-3 d-flex justify-content-between align-items-center">
        <a href="{{ route('home') }}" class="cf-brand">
            <span class="cf-brand-mark"><i class="bi bi-layers-half"></i></span>
            <span>CIVICFLOW</span>
        </a>
        <div class="d-flex align-items-center gap-3">
            <a href="{{ route('public.transparency') }}" class="text-decoration-none cf-text-slate small fw-medium d-none d-sm-inline">Public Expenditure</a>
            <a href="{{ route('login') }}" class="btn btn-outline-secondary btn-sm">Sign In</a>
            <a href="{{ route('register') }}" class="btn btn-primary btn-sm">Citizen Register</a>
        </div>
    </div>
</header>
<main class="cf-animate-enter">
    @if($errors->any())
        <div class="container pt-4">
            <div class="alert alert-danger border-0 shadow-sm">
                <ul class="mb-0 small">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif
    @yield('content')
</main>
@endauth

<div id="cf-toast-container" class="cf-toast-container" aria-live="polite">
    @if(session('status'))
        <div class="cf-toast is-success cf-animate-enter" data-autohide="true">
            <i class="bi bi-check-circle-fill text-success mt-1"></i>
            <div>{{ session('status') }}</div>
        </div>
    @endif
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('js/app-shell.js') }}"></script>
<script>
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('{{ asset('sw.js') }}').catch(() => {});
    });
}
</script>
@stack('scripts')
</body>
</html>
