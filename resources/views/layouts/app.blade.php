<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'CIVICFLOW') — Municipal Infrastructure & Accountability</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f4f6f9; }
        .navbar-brand { font-weight: 700; letter-spacing: 0.04em; }
        .card { border: none; box-shadow: 0 0.125rem 0.5rem rgba(0, 0, 0, 0.06); }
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

<main class="container-fluid px-4 py-4">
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>
