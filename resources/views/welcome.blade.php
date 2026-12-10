@extends('layouts.app')
@section('title', 'Intelligent Municipal Infrastructure Platform')

@section('content')
<section class="bg-white border-bottom py-5">
    <div class="container py-lg-4">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <span class="badge bg-primary-subtle text-primary mb-3 px-3 py-2">
                    Enterprise Municipal Infrastructure Platform
                </span>
                <h1 class="display-5 fw-bold mb-3" style="letter-spacing:-0.03em; color: var(--cf-navy);">
                    Intelligent Infrastructure.<br>
                    <span class="cf-text-royal">Transparent Governance.</span><br>
                    Better Cities.
                </h1>
                <p class="lead cf-text-slate mb-4" style="font-size:1.05rem;">
                    CIVICFLOW unifies GIS asset digital twins, citizen incident intake, intelligent duplicate detection,
                    explainable risk scoring, contractor accountability, and ledger-backed municipal finance in one platform.
                </p>
                <div class="d-flex flex-wrap gap-3">
                    @auth
                        <a href="{{ route('dashboard') }}" class="btn btn-primary btn-lg px-4">Open Workspace</a>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-primary btn-lg px-4">Sign In to Workspace</a>
                        <a href="{{ route('register') }}" class="btn btn-outline-secondary btn-lg px-4">Citizen Portal</a>
                    @endauth
                    <a href="{{ route('public.transparency') }}" class="btn btn-outline-primary btn-lg px-4">Public Ledger</a>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card overflow-hidden p-2 bg-white">
                    <div id="civic-hero-3d" style="height: 400px; width: 100%; border-radius: 10px; background: #F8FAFC;" aria-label="3D Architectural Civic Infrastructure Visualization">
                        <div class="d-flex align-items-center justify-content-center h-100 small cf-text-slate">
                            Loading 3D Civic Infrastructure Scene...
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="py-5" style="background-color: var(--cf-bg-secondary);">
    <div class="container py-3">
        <div class="row g-4">
            <div class="col-md-4">
                <div class="cf-metric-card h-100">
                    <div class="cf-icon-box mb-3" style="background: var(--cf-royal-soft); color: var(--cf-royal);"><i class="bi bi-map"></i></div>
                    <h5 class="fw-bold">GIS Digital Twin</h5>
                    <p class="small cf-text-slate mb-0">SRID 4326 spatial asset registry with condition tracking, inspection history, and clustered Leaflet mapping.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="cf-metric-card h-100">
                    <div class="cf-icon-box mb-3" style="background: var(--cf-cyan-soft); color: var(--cf-cyan);"><i class="bi bi-shield-check"></i></div>
                    <h5 class="fw-bold">Explainable Risk & Duplicates</h5>
                    <p class="small cf-text-slate mb-0">6-factor transparent risk scoring and multi-signal duplicate detection with perceptual image hashing.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="cf-metric-card h-100">
                    <div class="cf-icon-box mb-3" style="background: var(--cf-success-soft); color: var(--cf-success);"><i class="bi bi-cash-coin"></i></div>
                    <h5 class="fw-bold">Ledger & SLA Accountability</h5>
                    <p class="small cf-text-slate mb-0">Transaction-safe budget reservations, contractor scorecards, and autonomous Redis-queued SLA escalations.</p>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script type="module">
    import { initCivicHero } from @json(asset('js/three/civic-hero.js'));
    initCivicHero('civic-hero-3d');
</script>
@endpush
