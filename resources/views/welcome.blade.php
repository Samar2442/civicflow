@extends('layouts.app')
@section('title', 'Public Infrastructure & Accountability Platform')

@section('content')
<div class="row justify-content-center py-5">
    <div class="col-lg-9">
        <div class="card p-5">
            <span class="badge bg-primary align-self-start mb-3">Enterprise Municipal Infrastructure Platform</span>
            <h1 class="display-5 fw-bold mb-3">CIVICFLOW</h1>
            <p class="lead text-muted mb-4">
                Intelligent Public Infrastructure Management, Incident Accountability, Maintenance Coordination,
                Contractor Verification, and Financial Transparency.
            </p>
            <div class="d-flex gap-3">
                @auth
                    <a href="{{ route('dashboard') }}" class="btn btn-primary btn-lg">Go to My Dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-primary btn-lg">Sign In to Workspace</a>
                    <a href="{{ route('register') }}" class="btn btn-outline-secondary btn-lg">Citizen Registration</a>
                @endauth
            </div>
        </div>
    </div>
</div>
@endsection
