<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'CIVICFLOW') — Municipal Infrastructure & Accountability</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background-color: #f4f6f9; }
        .navbar-brand { font-weight: 700; letter-spacing: 0.04em; }
        .card { border: none; box-shadow: 0 0.125rem 0.5rem rgba(0, 0, 0, 0.06); }
        .sidebar-nav .nav-link { color: #334155; border-radius: 0.375rem; padding: 0.5rem 0.75rem; font-size: 0.92rem; }
        .sidebar-nav .nav-link:hover, .sidebar-nav .nav-link.active { background-color: #e9ecef; color: #0d6efd; font-weight: 600; }
        .bg-orange { background-color: #fd7e14 !important; }
    </style>
    @stack('styles')
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm">
    <div class="container-fluid px-4">
        <a class="navbar-brand" href="{{ route('home') }}">CIVICFLOW</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto">
                @auth
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('dashboard') }}">Dashboard</a>
                    </li>
                    @if(auth()->user()->requiresMfa())
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('mfa.setup') }}">
                                MFA Security
                                @if(auth()->user()->mfa_enabled)
                                    <span class="badge bg-success ms-1">Enabled</span>
                                @else
                                    <span class="badge bg-warning text-dark ms-1">Recommended</span>
                                @endif
                            </a>
                        </li>
                    @endif
                @endauth
            </ul>
            <ul class="navbar-nav ms-auto align-items-center">
                @auth
                    <li class="nav-item me-3 text-light small">
                        <strong>{{ auth()->user()->name }}</strong>
                        @if($role = auth()->user()->primaryRoleSlug())
                            <span class="badge bg-info text-dark ms-1">{{ $role->label() }}</span>
                        @endif
                    </li>
                    <li class="nav-item">
                        <form method="POST" action="{{ route('logout') }}" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-outline-light btn-sm">Sign Out</button>
                        </form>
                    </li>
                @else
                    <li class="nav-item me-2">
                        <a class="nav-link" href="{{ route('login') }}">Sign In</a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-primary btn-sm" href="{{ route('register') }}">Citizen Register</a>
                    </li>
                @endauth
            </ul>
        </div>
    </div>
</nav>

<div class="container-fluid">
    <div class="row">
        @auth
            <aside class="col-lg-2 col-md-3 bg-white border-end min-vh-100 py-3 px-3 d-none d-md-block">
                <div class="text-uppercase text-muted fw-semibold small mb-2 px-2">Workspace</div>
                <nav class="nav flex-column sidebar-nav gap-1 mb-4">
                    <a class="nav-link {{ request()->routeIs('dashboard*') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                        <i class="bi bi-speedometer2 me-2"></i>Role Console
                    </a>
                    @if(auth()->user()->hasPermission('incident.report'))
                        <a class="nav-link {{ request()->routeIs('citizen.incidents.create') ? 'active' : '' }}" href="{{ route('citizen.incidents.create') }}">
                            <i class="bi bi-exclamation-triangle me-2"></i>Report an Issue
                        </a>
                        <a class="nav-link {{ request()->routeIs('citizen.incidents.index') || request()->routeIs('citizen.incidents.show') ? 'active' : '' }}" href="{{ route('citizen.incidents.index') }}">
                            <i class="bi bi-list-check me-2"></i>My Incidents
                        </a>
                    @endif
                    @if(auth()->user()->hasPermission('incident.view'))
                        <a class="nav-link {{ request()->routeIs('staff.incidents.index') || request()->routeIs('staff.incidents.show') ? 'active' : '' }}" href="{{ route('staff.incidents.index') }}">
                            <i class="bi bi-inbox me-2"></i>Incident Queue
                        </a>
                        <a class="nav-link {{ request()->routeIs('staff.incidents.map') ? 'active' : '' }}" href="{{ route('staff.incidents.map') }}">
                            <i class="bi bi-pin-map me-2"></i>Incident Map
                        </a>
                        <a class="nav-link {{ request()->routeIs('staff.incidents.history') ? 'active' : '' }}" href="{{ route('staff.incidents.history') }}">
                            <i class="bi bi-clock-history me-2"></i>Incident History
                        </a>
                    @endif
                    @if(auth()->user()->hasPermission('incident.review_duplicates'))
                        <a class="nav-link {{ request()->routeIs('staff.duplicates.*') ? 'active' : '' }}" href="{{ route('staff.duplicates.index') }}">
                            <i class="bi bi-intersect me-2"></i>Duplicate Review
                        </a>
                    @endif
                    @if(auth()->user()->hasPermission('risk.view'))
                        <a class="nav-link {{ request()->routeIs('staff.risk.*') ? 'active' : '' }}" href="{{ route('staff.risk.queue') }}">
                            <i class="bi bi-shield-exclamation me-2"></i>Risk Priority Queue
                        </a>
                    @endif
                    @if(auth()->user()->hasPermission('asset.view'))
                        <a class="nav-link {{ request()->routeIs('infrastructure.dashboard') ? 'active' : '' }}" href="{{ route('infrastructure.dashboard') }}">
                            <i class="bi bi-grid-1x2 me-2"></i>Infrastructure Hub
                        </a>
                        <a class="nav-link {{ request()->routeIs('assets.index') ? 'active' : '' }}" href="{{ route('assets.index') }}">
                            <i class="bi bi-hdd-stack me-2"></i>Asset Registry
                        </a>
                        @if(auth()->user()->hasPermission('asset.manage'))
                            <a class="nav-link {{ request()->routeIs('assets.create') ? 'active' : '' }}" href="{{ route('assets.create') }}">
                                <i class="bi bi-plus-circle me-2"></i>Add New Asset
                            </a>
                        @endif
                        <a class="nav-link {{ request()->routeIs('infrastructure.gis*') ? 'active' : '' }}" href="{{ route('infrastructure.gis') }}">
                            <i class="bi bi-map me-2"></i>GIS Digital Twin
                        </a>
                        <a class="nav-link {{ request()->routeIs('infrastructure.inspections.*') ? 'active' : '' }}" href="{{ route('infrastructure.inspections.index') }}">
                            <i class="bi bi-clipboard-check me-2"></i>Inspection History
                        </a>
                        <a class="nav-link {{ request()->routeIs('infrastructure.maintenance.*') ? 'active' : '' }}" href="{{ route('infrastructure.maintenance.index') }}">
                            <i class="bi bi-tools me-2"></i>Maintenance History
                        </a>
                        <a class="nav-link {{ request()->routeIs('infrastructure.categories.*') ? 'active' : '' }}" href="{{ route('infrastructure.categories.index') }}">
                            <i class="bi bi-tags me-2"></i>Asset Categories
                        </a>
                        <a class="nav-link {{ request()->routeIs('infrastructure.reports') ? 'active' : '' }}" href="{{ route('infrastructure.reports') }}">
                            <i class="bi bi-bar-chart-line me-2"></i>Asset Reports
                        </a>
                    @endif
                </nav>
            </aside>
        @endauth
        <main class="@auth col-lg-10 col-md-9 @else col-12 @endauth px-4 py-4">
    @if(session('status'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('status') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('recovery_codes'))
        <div class="alert alert-warning">
            <h6 class="fw-bold mb-2">Save Your MFA Recovery Codes</h6>
            <p class="small mb-2">Store these one-time recovery codes securely. They will not be shown again:</p>
            <div class="d-flex flex-wrap gap-2">
                @foreach(session('recovery_codes') as $code)
                    <code class="bg-white px-2 py-1 rounded border">{{ $code }}</code>
                @endforeach
            </div>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @yield('content')
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>
