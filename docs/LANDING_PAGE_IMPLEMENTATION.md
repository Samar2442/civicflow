# CIVICFLOW Landing Page Implementation

## Architecture
- **Controller**: `App\Http\Controllers\PublicLandingController`
- **Service**: `App\Services\MetropolitanLandingService` (Redis-cached overview metrics, category breakdown, searchable ULB directory, public GIS payload, analytics time-series, and active emergency alerts)
- **View**: `resources/views/welcome.blade.php`
- **Frontend Modules**:
  - `public/js/three/civic-hero.js` — Lightweight Three.js architectural hero inspired by Kolkata (Howrah Bridge-inspired cantilever silhouette, Hooghly River corridor, emerald/blue infrastructure nodes, `prefers-reduced-motion` & IntersectionObserver pause).
  - `public/js/landing-kolkata.js` — Animated counters, Leaflet.js KMA GIS Explorer, Chart.js analytics (`7d`, `30d`, `90d`, `year`), and live AJAX municipality directory filtering.

## Public Read-Only API Endpoints (`routes/api.php`, `throttle:60,1`)
- `GET /api/public/metropolitan/overview`
- `GET /api/public/metropolitan/municipalities`
- `GET /api/public/metropolitan/infrastructure`
- `GET /api/public/metropolitan/incidents/statistics`
- `GET /api/public/metropolitan/risk-distribution`
- `GET /api/public/metropolitan/emergency-alerts`
- `GET /api/public/metropolitan/analytics`
- `GET /api/public/metropolitan/gis`
