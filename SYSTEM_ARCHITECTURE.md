# CIVICFLOW — System Architecture

## Architectural Style
CIVICFLOW is implemented as a **Modular Monolith** on **Laravel 13** and **PHP 8.4**, keeping HTTP controllers thin and delegating domain rules to dedicated `Services`, `Policies`, `Middleware`, `Enums`, and `FormRequest` classes.

## Container Topology
- `civicflow_nginx` (`nginx:1.27-alpine`): Serves static assets and proxies PHP requests on port `8080` to `civicflow_app:9000`.
- `civicflow_app` (`php:8.4-fpm`): Application runtime with `pdo_mysql`, `gd`, `bcmath`, `intl`, `pcntl`, `zip`, `opcache`, and `redis` extensions.
- `civicflow_mysql` (`mysql:8.0`): Primary relational & spatial store (`civicflow` and `civicflow_test`).
- `civicflow_redis` (`redis:7-alpine`): Session store, application cache, rate limiter, and queue backend.
- `civicflow_queue`: Background queue worker (`php artisan queue:work redis`).
- `civicflow_scheduler`: Autonomous Laravel scheduler (`php artisan schedule:work`).

## Phase 2 Modules
- **Infrastructure Registry**: `AssetService`, `AssetInspectionService`, `AssetMaintenanceService`, `AssetDocumentService`.
- **GIS Digital Twin**: `GisService` (WGS84 / SRID 4326 spatial queries + `ST_Distance_Sphere` proximity search) + `Leaflet.js` & `MarkerCluster` frontend.

## Phase 3 & Phase 4 Modules
- **Incident Intake & Lifecycle**: `IncidentService`, `IncidentLifecycleService`, `IncidentEvidenceService`.
- **Duplicate Detection**: `DuplicateDetectionService`, `TextSimilarityService`, `PerceptualHashService` (64-bit dHash).
- **Dynamic Risk Engine**: `RiskScoringService` + `RiskFactorConfiguration`.
- **Async Queue Processing**: `ProcessIncidentIntelligenceJob` dispatched to Redis after transaction commit.

## Phase 5 & Phase 6 Modules
- **Operations & Contractors**: `InspectionService`, `WorkOrderLifecycleService`, `ContractorService`, `ContractorPerformanceService`.
- **Financial Ledger**: `BudgetLedgerService` (integer minor currency units + `lockForUpdate`), `ExpenditureService`.
- **Autonomous SLA & Timeline**: `SlaService`, `EvaluateSlaDeadlinesJob` (scheduled every 5 minutes in `routes/console.php`), `CivicFlowOperationalNotification`, `IncidentTimelineService`.
