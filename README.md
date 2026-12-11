<div align="center">

<img src="https://capsule-render.vercel.app/api?type=waving&color=0:073D2B,50:087F5B,100:174A91&height=210&section=header&text=CIVICFLOW&fontSize=54&fontColor=FFFFFF&fontAlignY=38&desc=Intelligent%20Public%20Infrastructure%20Management%20%26%20Accountability%20Platform&descAlignY=58&descSize=16&animation=fadeIn" width="100%" alt="CIVICFLOW Header Banner" />

<br />

[![PHP 8.4](https://img.shields.io/badge/PHP-8.4-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net/)
[![Laravel 13](https://img.shields.io/badge/Laravel-13-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com/)
[![MySQL 8.0](https://img.shields.io/badge/MySQL-8.0-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://www.mysql.com/)
[![Redis 7](https://img.shields.io/badge/Redis-7-DC382D?style=for-the-badge&logo=redis&logoColor=white)](https://redis.io/)
[![Docker Compose](https://img.shields.io/badge/Docker-Compose-2496ED?style=for-the-badge&logo=docker&logoColor=white)](https://docs.docker.com/compose/)
[![Bootstrap 5.3](https://img.shields.io/badge/Bootstrap-5.3-7952B3?style=for-the-badge&logo=bootstrap&logoColor=white)](https://getbootstrap.com/)

<br />

[![GitHub Last Commit](https://img.shields.io/github/last-commit/Samar2442/civicflow?style=flat-square&color=087F5B)](https://github.com/Samar2442/civicflow/commits/main)
[![GitHub Top Language](https://img.shields.io/github/languages/top/Samar2442/civicflow?style=flat-square&color=2563EB)](https://github.com/Samar2442/civicflow)
[![GitHub Issues](https://img.shields.io/github/issues/Samar2442/civicflow?style=flat-square&color=0B593E)](https://github.com/Samar2442/civicflow/issues)
[![GitHub Pull Requests](https://img.shields.io/github/issues-pr/Samar2442/civicflow?style=flat-square&color=174A91)](https://github.com/Samar2442/civicflow/pulls)

<p align="center">
  <strong>End-to-end municipal infrastructure digital twin, citizen incident intake, explainable risk scoring, contractor accountability, and ledger-backed financial governance.</strong>
</p>

<p align="center">
  <a href="#overview">Overview</a> •
  <a href="#core-features">Core Features</a> •
  <a href="#system-architecture">Architecture</a> •
  <a href="#user-roles--permissions">RBAC</a> •
  <a href="#installation-and-local-development">Installation</a> •
  <a href="#security-architecture">Security</a> •
  <a href="#testing-and-quality-assurance">Testing</a> •
  <a href="#project-roadmap">Roadmap</a>
</p>

</div>

---

## Overview

**CIVICFLOW** is an enterprise-grade, modular-monolith municipal infrastructure management and public accountability platform built with **Laravel 13**, **PHP 8.4**, **MySQL 8.0**, **Redis 7**, and **Docker Compose**.

Traditional municipal complaint portals stop at ticket creation—leaving duplicate reports unlinked, repair priorities subjective, contractors unverified, and public budgets disconnected from physical work orders. CIVICFLOW replaces disconnected spreadsheets and opaque ticket queues with a unified operational pipeline:

- **Citizens** report geolocated issues with evidence, track live progress, participate in community repair verification, and receive targeted emergency alerts.
- **Field Officers** perform GPS-tagged inspections (with an offline-first IndexedDB PWA workspace), verify completed contractor work, and flag rework.
- **Department Heads & Municipal Administrators** review duplicate candidates, monitor 6-factor risk queues, approve budgets and work orders, and balance field workloads.
- **Contractors** receive scoped work orders, submit before/after completion evidence, and build transparent performance scorecards without self-approval privileges.
- **Auditors** inspect read-only financial ledgers, anomaly risk indicators, and complete accountability timelines isolated by municipality.

---

## Real-World Problems and Solutions

| Traditional Municipal Problem | CIVICFLOW Solution | Status |
|---|---|---|
| Untracked or opaque citizen complaints | Centralized intake with concurrent-safe `CVF-YYYY-NNNNNN` references and 14-state lifecycle | Implemented |
| Duplicate reports flooding departments | Multi-signal duplicate engine (GPS proximity, category, text similarity, 64-bit dHash perceptual image hashing) | Implemented |
| Subjective repair prioritization | Explainable 6-factor Dynamic Risk Scoring Engine with configurable municipal weights | Implemented |
| Delayed maintenance and missed deadlines | Working-hours and holiday-aware SLA engine with autonomous Redis-queued escalations | Implemented |
| Poor contractor accountability | 13-state work order lifecycle, mandatory before/after evidence, officer verification, and rework loops | Implemented |
| Limited infrastructure visibility | SRID 4326 spatial Asset Registry and multi-layer Leaflet.js GIS Digital Twin | Implemented |
| Lack of financial transparency | Integer minor-currency (`*_cents`) Budget Ledger with `lockForUpdate()` reservations and public transparency view | Implemented |
| Weak auditability | Immutable `AuditLogger` trail, anomaly risk flags, and auditor triage workflow | Implemented |

---

## Core Features

1. **Infrastructure Registry & GIS Digital Twin** *(Implemented)* — 12 asset categories, MySQL 8.0 SRID 4326 spatial indexing, condition/status lifecycles, inspection & maintenance histories, private document vault, and multi-layer Leaflet.js + MarkerCluster + Heatmap explorer.
2. **Citizen Incident Reporting** *(Implemented)* — 14 incident categories, Leaflet location picker, concurrent-safe `CVF-YYYY-NNNNNN` reference generation, citizen portal, and municipal staff triage console.
3. **Evidence Management** *(Implemented)* — Strict MIME/extension validation, private disk storage, GD thumbnail generation, authorized download routes, and internal-note separation.
4. **Duplicate Incident Detection** *(Implemented)* — Weighted scoring across geographic proximity, category, normalized text tokens, 64-bit dHash perceptual image hashing, and time windows with cycle-safe canonical linking.
5. **Dynamic Risk Scoring** *(Implemented)* — Explainable 6-factor scoring (Safety, Public Impact, Location Importance, Issue Duration, Emergency Potential, Infrastructure Vulnerability) executed asynchronously via `ProcessIncidentIntelligenceJob`.
6. **Inspection Management** *(Implemented)* — Scheduled field inspections with separation of duties preventing inspectors from approving their own reviews.
7. **Work Order Management** *(Implemented)* — 13-state controlled `WorkOrderLifecycleService` with cost-threshold approvals and budget reservations.
8. **Contractor Accountability** *(Implemented)* — Contractor verification registry, before/after evidence verification, rework tracking, and 6-factor performance scorecards.
9. **SLA Monitoring & Escalation** *(Implemented)* — Configurable policies, pause/exception auditing, and `EvaluateSlaDeadlinesJob` running every 5 minutes via Laravel Scheduler.
10. **Financial Accountability** *(Implemented)* — Integer-cent budget allocations, `lockForUpdate()` reservations preventing negative balances, expenditure/payment approvals, and sanitized public expenditure summaries.
11. **Role-Based Access Control (RBAC)** *(Implemented)* — 7 system roles, granular permission middleware, Laravel Policies, municipality-level data isolation, and TOTP MFA for administrative roles.
12. **Audit Logs and Transparency** *(Implemented)* — Centralized `AuditLogger` capturing lifecycle transitions, financial approvals, emergency alert actions, anomaly reviews, and analytics exports.
13. **Offline-First Field Operations** *(Implemented)* — Installable PWA (`manifest.webmanifest`, `sw.js`), IndexedDB task caching and offline queue (`pwa-field.js`), manual sync fallback, and UUID-idempotent server synchronization (`/operations/pwa/sync`).
14. **Community Verification & Emergency Alerts** *(Implemented)* — Anti-duplicate citizen repair verification (reopening incidents on conflicting feedback without auto-closing critical issues) and ward-targeted emergency alerts.
15. **Predictive Analytics, Allocation & Anomaly Detection** *(Implemented — Rule-Based / Statistical Foundation)* — Statistical failure recurrence scoring (explicitly flagging insufficient data when history < 2 records), workload-based allocation recommendations requiring human approval, and rule-based anomaly flags for auditor review.

---

## System Architecture

CIVICFLOW follows a **modular Laravel monolith** architecture: thin HTTP controllers delegate validation to Form Requests, business rules and transactions to dedicated Services, authorization to Laravel Policies and middleware, and asynchronous workloads to Redis queues and the Laravel Scheduler.

```mermaid
flowchart TD
    U["Citizens · Field Officers · Contractors · Administrators · Auditors"] --> N["Nginx 1.27 Reverse Proxy (:8080)"]
    N --> L["Laravel 13 Blade UI & Public API (/api/public/metropolitan/*)"]
    L --> SEC["Auth · TOTP MFA · RBAC Middleware · Municipality Scope · Policies"]
    SEC --> MOD["Domain Services: Assets/GIS · Incidents · Duplicates · Risk · Work Orders · Finance · SLA · PWA · Intelligence"]
    MOD --> DB[("MySQL 8.0 (SRID 4326 + Ledger)")]
    MOD --> RED[("Redis 7 (Cache · Sessions · Queues)")]
    MOD --> STG["Local & Private Evidence Storage"]
    RED --> QW["Queue Worker (ProcessIncidentIntelligenceJob)"]
    SCH["Laravel Scheduler (*/5 * * * *)"] --> SLA["EvaluateSlaDeadlinesJob"]
    SLA --> RED
```

- **Backend Architecture**: Modular services under `app/Services/` (`IncidentService`, `DuplicateDetectionService`, `RiskScoringService`, `WorkOrderLifecycleService`, `BudgetLedgerService`, `SlaService`, `OfflineSyncService`, `CommunityVerificationService`, `EmergencyAlertService`, `PredictiveMaintenanceService`, `ResourceAllocationService`, `AnomalyDetectionService`, `MetropolitanLandingService`).
- **Database & Spatial Layer**: MySQL 8.0 with strict foreign keys, composite indexes, integer minor currency units (`*_cents`), and `POINT` SRID 4326 spatial columns on `assets` and `incidents`.
- **Queue & Scheduled Automation**: Dedicated `civicflow_queue` worker and `civicflow_scheduler` container executing `EvaluateSlaDeadlinesJob` every 5 minutes.
- **Public & Kolkata Metropolitan Showcase**: Read-only rate-limited (`throttle:60,1`) JSON endpoints in `routes/api.php` powering the KMA landing page, GIS explorer, Chart.js analytics, and Three.js architectural hero.

---

## Technology Stack

| Layer | Technology |
|---|---|
| **Backend** | PHP 8.4, Laravel 13, Laravel Sanctum, PragmaRX Google2FA |
| **Database** | MySQL 8.0 (with SRID 4326 spatial support) |
| **Caching, Sessions & Queues** | Redis 7 (`phpredis`) |
| **Frontend** | Laravel Blade, Bootstrap 5.3, HTML5, CSS3, ES6+ JavaScript |
| **GIS & Mapping** | Leaflet.js, Leaflet.markercluster, Leaflet.heat |
| **Analytics & 3D** | Chart.js 4, Three.js (ES modules) |
| **Infrastructure** | Docker, Docker Compose, Nginx 1.27, phpMyAdmin |
| **Testing & Quality** | PHPUnit 12, Laravel Pint |

---

## User Roles & Permissions

| Role | Slug | Core Responsibilities & Boundaries |
|---|---|---|
| **Super Admin** | `super_admin` | Platform-wide governance across all municipalities; TOTP MFA required |
| **Municipal Administrator** | `municipal_admin` | Municipality-scoped user, department, risk policy, budget, and alert management; TOTP MFA required |
| **Department Head** | `department_head` | Department-scoped incident triage, inspection review, work order creation/approval; TOTP MFA required |
| **Field Officer** | `field_officer` | Assigned inspections, offline PWA sync, before/after contractor work verification; no financial approvals |
| **Contractor** | `contractor` | Scoped view of assigned work orders, commencement, progress, and completion evidence; cannot self-approve |
| **Citizen** | `citizen` | Incident submission, own-report tracking, community repair verification, public transparency & alerts |
| **Auditor** | `auditor` | Strictly read-only operational/financial access plus investigative anomaly flag triage; TOTP MFA required |

---

## Application Screenshots

> **Screenshot Gallery Placeholder**: No rendered UI screenshot image files (`.png`/`.webp`) are currently committed in this repository. To populate this gallery with real captures from your local instance (`http://localhost:8080`), save screenshots under `docs/screenshots/` and replace the placeholders below.

| View | Planned Capture Path |
|---|---|
| **Kolkata Cinematic Landing Page & 3D Hero** | `docs/screenshots/landing-page.png` |
| **Role-Based Operational Dashboard** | `docs/screenshots/dashboard.png` |
| **Multi-Layer Infrastructure GIS Map** | `docs/screenshots/gis-map.png` |
| **Incident Triage, Duplicates & Risk Queue** | `docs/screenshots/incidents.png` |
| **Work Orders & Contractor Verification** | `docs/screenshots/work-orders.png` |
| **Accountability Analytics & Financial Ledger** | `docs/screenshots/analytics.png` |
| **Citizen Portal & Community Verification** | `docs/screenshots/citizen-portal.png` |

---

## Installation and Local Development

### Prerequisites
- [Docker Desktop](https://www.docker.com/products/docker-desktop/) (with Docker Compose v2)
- Git

### Step-by-Step Setup

1. **Clone the repository**
   ```powershell
   git clone https://github.com/Samar2442/civicflow.git
   cd civicflow
   ```

2. **Create environment configuration**
   ```powershell
   Copy-Item .env.example .env
   ```

3. **Build and start all Docker services** (`app`, `nginx`, `mysql`, `redis`, `queue`, `scheduler`, `phpmyadmin`)
   ```powershell
   docker compose up -d --build
   ```

4. **Install PHP dependencies and initialize Laravel**
   ```powershell
   docker compose exec -T app composer install
   docker compose exec -T app php artisan key:generate
   docker compose exec -T app php artisan migrate
   docker compose exec -T app php artisan storage:link
   ```

5. **Seed core roles, categories, or the Kolkata Metropolitan Area (KMA) demo dataset**
   ```powershell
   # Core structure + 7 demo role accounts:
   docker compose exec -T app php artisan db:seed

   # Optional: Full KMA synthetic dataset (50 ULBs, 250 citizens, 1,500+ operational records):
   docker compose exec -T app php artisan civicflow:seed-demo
   ```

6. **Access the application**
   - **CIVICFLOW Web Application**: `http://localhost:8080`
   - **phpMyAdmin**: `http://localhost:8081`
   - Restricted demo login details are documented in [docs/DEMO_CREDENTIALS.md](docs/DEMO_CREDENTIALS.md).

7. **Safely stop containers** (preserves MySQL & Redis Docker volumes)
   ```powershell
   docker compose stop
   ```

---

## Security Architecture

- **Server-Side RBAC & Policies**: All routes enforce `permission:*` middleware and Laravel Policies; frontend controls never substitute for backend authorization.
- **Municipality & Citizen Isolation**: `EnsureMunicipalityScope` (`municipality.scope`) and service-level query scoping prevent cross-municipality IDOR access; citizens cannot view other citizens' reports or internal staff notes (`is_internal = true`).
- **Administrative MFA**: `EnsureMfaVerified` enforces TOTP MFA (`pragmarx/google2fa`) for `super_admin`, `municipal_admin`, `department_head`, and `auditor`.
- **Separation of Duties & Ledger Integrity**: Contractors cannot approve their own work or payments; Field Officers cannot approve financial records; budget reservations use `DB::transaction()` with row locking (`lockForUpdate()`).
- **Private Evidence & Validation**: Uploaded evidence is validated by MIME type and extension, stored on private disks, and served only through authorized controller endpoints.
- **Rate Limiting & Audit Trails**: Throttling is applied to login (`throttle:login`), community verification (`throttle:20,1`), and public APIs (`throttle:60,1`), while `AuditLogger` logs security and operational mutations.

---

## Testing and Quality Assurance

CIVICFLOW uses **PHPUnit 12** running against a dedicated MySQL 8.0 test database (`civicflow_test` configured in `phpunit.xml`).

```powershell
# Run the full test suite
docker compose exec -T app php artisan test --ansi

# Run targeted suites
docker compose exec -T app php artisan test tests/Feature/SecurityAndIsolationTest.php --ansi
docker compose exec -T app php artisan test tests/Feature/KolkataLandingAndDemoTest.php --ansi
```

- **Core Platform Suite (Phases 0–8)** (`php artisan test --ansi` executed prior to the KMA demo seeder addition): **47 passed (283 assertions)** covering unit tests (`DuplicateAndRiskUnitTest`), RBAC, MFA, municipality isolation, asset/GIS security, incident intake, duplicate detection, risk scoring, inspections/work orders, financial ledger, SLA escalations, offline PWA sync, community verification, emergency alerts, predictive maintenance, resource allocation, anomaly detection, and analytics exports.
- **Kolkata Landing & Demo Seeder Suite** (`tests/Feature/KolkataLandingAndDemoTest.php` + `ExampleTest.php` executed after the cinematic landing upgrade): **2 passed (64 assertions)** verifying 50 KMA local bodies (42 verified + 8 synthetic placeholders), 250 synthetic citizens, 1,500+ operational records, public API PII redaction, and safe `civicflow:reset-demo` cleanup.

---

## Project Roadmap

- **Completed**:
  - Phase 0–1: Docker Compose stack, Laravel 13, 7-role RBAC, TOTP MFA, Municipality Isolation, `AuditLogger`.
  - Phase 2: Infrastructure Asset Registry (12 categories), SRID 4326 GIS Digital Twin, Inspection & Maintenance Histories.
  - Phase 3–4: Citizen Incident Intake, Private Evidence Vault, Multi-Signal Duplicate Detection, Dynamic 6-Factor Risk Scoring.
  - Phase 5–6: Field Inspections, 13-State Work Orders, Contractor Scorecards, Integer-Cent Financial Ledger, Autonomous Redis SLA Engine.
  - Phase 7–8: Offline Field Officer PWA, Community Verification, Emergency Alerts, Statistical Predictive Failure Indicators, Resource Allocation Recommendations, Anomaly Triage, and Accountability Exports.
  - Kolkata Showcase: 50-ULB KMA Demo Seeder (`civicflow:seed-demo` / `civicflow:reset-demo`), Public Metropolitan APIs, and Cinematic Landing Page.
- **In Progress**:
  - Capturing and curating UI screenshots for `docs/screenshots/`.
  - Automated CI workflow & browser E2E test execution with headless Chrome/Playwright.

---

## Future Scope (Planned)

- **ML-Trained Failure Prediction**: Replace deterministic statistical recurrence scoring with calibrated survival/time-series models once longitudinal municipal training data is accumulated.
- **Automated GeoJSON Ward & ULB Boundaries**: Integrate verified official administrative boundary polygons when licensed municipal shapefiles are available.
- **External Notification Gateways**: Wire production SMS/WhatsApp providers for emergency alert broadcasting alongside database/email channels.
- **Multilingual Public Portal**: Add Bengali and Hindi localization packs on top of the accessibility-ready Blade UI.

---

## Contribution Guidelines

1. Fork the repository (`https://github.com/Samar2442/civicflow`).
2. Create a feature branch (`git checkout -b feature/your-feature-name`).
3. Implement your changes following Laravel modular monolith conventions (thin controllers, Form Requests, Services, Policies).
4. Run PHPUnit tests (`docker compose exec -T app php artisan test --ansi`) and code style checks (`docker compose exec -T app ./vendor/bin/pint --test`).
5. Commit with clear messages and open a Pull Request.

---

## License and Acknowledgements

- **License**: No `LICENSE` file is currently present in the repository. Licensing terms are to be determined by the repository maintainer (`Samar2442`).
- **Media & Data Acknowledgements**:
  - Kolkata landmark, archival, and video assets in `public/media/kolkata/` are sourced from Wikimedia Commons under Public Domain, CC0, CC BY, and CC BY-SA licenses; full attributions are listed in [docs/KOLKATA_MEDIA_CREDITS.md](docs/KOLKATA_MEDIA_CREDITS.md).
  - Urban Local Body classifications for the Kolkata Metropolitan Area reference public directories from KMDA and WBUD&MA; see [docs/MUNICIPALITY_DATA_SOURCES.md](docs/MUNICIPALITY_DATA_SOURCES.md).

---

<div align="center">

**CIVICFLOW** — *Intelligent Public Infrastructure Management & Accountability Platform*

[GitHub Repository](https://github.com/Samar2442/civicflow) · Built with Laravel 13, PHP 8.4, MySQL 8.0, Redis 7, Leaflet.js, Chart.js &amp; Three.js

<img src="https://capsule-render.vercel.app/api?type=waving&color=0:174A91,50:087F5B,100:073D2B&height=100&section=footer" width="100%" alt="CIVICFLOW Footer Wave" />

</div>
