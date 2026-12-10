# CIVICFLOW — UI/UX Redesign Pre-Implementation Audit

## 1. Current UI & Asset Inspection
- **Layout Shell**: `resources/views/layouts/app.blade.php` currently uses a dark Bootstrap navbar (`navbar-dark bg-dark`), default Bootstrap 5.3 CDN styling, `#f4f6f9` body background, basic `col-lg-2` static sidebar without collapse/drawer/breadcrumbs/notification center/global search.
- **Dashboards**: `dashboards/*.blade.php` (7 role views) — `department-head`, `field-officer`, `contractor`, `citizen` still show Phase 1 placeholder `alert-info` banners instead of real DB-backed metrics and charts.
- **Landing Page**: `welcome.blade.php` uses a plain Bootstrap card with no visual hierarchy or 3D architectural scene.
- **GIS Map**: `infrastructure/gis/map.blade.php` uses default OpenStreetMap tiles and standard Bootstrap cards rather than a floating white control deck, light CartoDB Positron tiles, and slide-over detail drawer.
- **CSS / JS Pipeline**: No `public/build` directory (Vite is not compiled inside the PHP 8.4 Docker container). No Three.js modules exist yet.

## 2. Inconsistent Design Elements Identified
1. Dark top navbar (`bg-dark`) conflicts with a pure-white SaaS visual identity.
2. Mixed `bg-dark` badges on reference codes (`CVF-*`, `AST-*`, `WO-*`) and default Bootstrap form controls/tables look like a generic admin template.
3. Missing centralized CSS design tokens, tabular numeric formatting, toast notification system, and `prefers-reduced-motion` rules.

## 3. Redesign Architecture & Implementation Plan
1. **Centralized White-First Design System** (`public/css/design-system/`): `tokens.css`, `typography.css`, `layout.css`, `components.css`, `animations.css`, `utilities.css`, `app.css`.
2. **Application Shell**: Pure-white collapsible sidebar (`260px` &harr; `76px`), mobile slide-over drawer, white topbar with breadcrumbs, global search, real DB notification center, user profile menu, and toast container.
3. **Three.js ES Modules** (`public/js/three/`):
   - `civic-hero.js` (Landing page minimalist white architectural city + blue/cyan signal nodes).
   - `infra-twin.js` (Administrative 3D infrastructure & risk node visualization fed by real backend data).
   - `civic-loader.js` (Lightweight civic network node loader).
4. **Role Dashboards & Modules**: Upgrade `DashboardController` to pass real DB queries to all 7 dashboards + Chart.js white-theme charts + 3D twin; upgrade Landing, Auth/MFA, GIS Map, and global Bootstrap component overrides so every module shares one cohesive Linear/Stripe-inspired white-first language.
5. **Verification**: Run all 40 existing automated tests + route/view checks + accessibility & reduced-motion audit.
