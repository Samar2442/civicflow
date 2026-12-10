@extends('layouts.app')
@section('title', 'Intelligent Municipal Infrastructure Platform')

@section('content')
<section class="py-5" style="background: linear-gradient(135deg, #073D2B 0%, #087F5B 52%, #174A91 100%); color: #FFFFFF;">
    <div class="container py-lg-4">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <span class="cf-hero-pill mb-3" style="background:rgba(255,255,255,0.14);border:1px solid rgba(255,255,255,0.22);border-radius:999px;padding:0.35rem 0.9rem;font-size:0.78rem;display:inline-block;">
                    Intelligent Public Infrastructure Intelligence
                </span>
                <h1 class="display-5 fw-bold text-white mb-3" style="letter-spacing:-0.03em;">
                    Intelligent Infrastructure.<br>
                    Transparent Governance.<br>
                    Better Cities.
                </h1>
                <p class="lead mb-4" style="color: rgba(255,255,255,0.85); font-size:1.05rem;">
                    CIVICFLOW unifies GIS asset digital twins, citizen incident intake, intelligent duplicate detection,
                    explainable risk scoring, contractor accountability, and ledger-backed municipal finance.
                </p>
                <div class="d-flex flex-wrap gap-3">
                    @auth
                        <a href="{{ route('dashboard') }}" class="btn btn-light btn-lg px-4 fw-semibold">Open Workspace</a>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-light btn-lg px-4 fw-semibold">Sign In</a>
                        <a href="{{ route('register') }}" class="btn btn-outline-light btn-lg px-4">Citizen Portal</a>
                    @endauth
                    <a href="{{ route('public.transparency') }}" class="btn btn-outline-light btn-lg px-4">Public Ledger</a>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card overflow-hidden p-2 bg-white border-0 shadow-lg">
                    <div id="civic-hero-3d" style="height: 400px; width: 100%; border-radius: 16px; background: #FAFCFB;" aria-label="3D Smart City Infrastructure Visualization">
                        <div class="d-flex align-items-center justify-content-center h-100 small cf-text-slate">
                            Loading 3D Smart-City Infrastructure Scene...
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="py-5" style="background-color: var(--cf-soft-white);">
    <div class="container py-3">
        <div class="row g-4">
            <div class="col-md-4">
                <div class="cf-analytics-card">
                    <div class="cf-icon-box mb-3" style="background: var(--cf-emerald-soft); color: var(--cf-emerald);"><i class="bi bi-map"></i></div>
                    <h5 class="fw-bold">GIS Digital Twin</h5>
                    <p class="small cf-text-slate mb-0">SRID 4326 spatial asset registry with condition tracking, inspection history, and clustered Leaflet mapping.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="cf-analytics-card">
                    <div class="cf-icon-box mb-3" style="background: var(--cf-blue-soft); color: var(--cf-blue);"><i class="bi bi-shield-check"></i></div>
                    <h5 class="fw-bold">Explainable Risk & Duplicates</h5>
                    <p class="small cf-text-slate mb-0">6-factor transparent risk scoring and multi-signal duplicate detection with perceptual image hashing.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="cf-analytics-card">
                    <div class="cf-icon-box mb-3" style="background: var(--cf-emerald-soft); color: var(--cf-low);"><i class="bi bi-cash-coin"></i></div>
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
