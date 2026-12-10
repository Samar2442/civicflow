# CIVICFLOW — Development Roadmap

- [x] **Phase 0: Foundation & Infrastructure** — Git, Docker Compose (`app`, `nginx`, `mysql`, `redis`, `queue`, `scheduler`), Laravel 13, Sanctum, Redis cache/queue/session, PHPUnit.
- [x] **Phase 1: Core Governance, RBAC & Security** — Municipalities, Wards, Departments, Users, 7 Roles, Granular Permissions, Policies/Gates, Middleware (`role`, `permission`, `municipality.scope`, `mfa.verified`), TOTP MFA, AuditLogger, 7 Role Dashboards, Security Tests.
- [x] **Phase 2: Infrastructure Registry & GIS Digital Twin** — `asset_categories`, `assets` (SRID 4326 spatial index), `asset_condition_histories`, `asset_inspections`, `asset_maintenance_histories`, `asset_documents` (private disk), Leaflet + MarkerCluster GIS map & 10 Blade views.
- [x] **Phase 3: Citizen Portal, Incident Intake & Evidence Management** — 14 incident categories, `CVF-YYYY-NNNNNN` reference sequence, 14-state controlled lifecycle, private evidence vault + GD thumbnails, Citizen & Staff portals.
- [x] **Phase 4: Duplicate Detection & Dynamic Risk Engine** — Multi-signal duplicate engine (Geo + Category + Text + dHash + Time), cycle-safe canonical linking, explainable 6-factor risk scoring, Redis queue `ProcessIncidentIntelligenceJob`.
- [ ] **Phase 5: Field Inspections, Work Orders & Contractor Accountability** — Inspections, work orders, contractor evidence, field verification, rework loop, community feedback.
- [ ] **Phase 6: Financial Accountability & Audit Engine** — Budgets, transactional expenditure approvals, anomaly detection, Auditor workspace.
- [ ] **Phase 7: SLA Automation, Notifications, Emergency Alerts & Field PWA** — Autonomous Scheduler/Queue escalations, emergency alerts, offline-first PWA sync.
- [ ] **Phase 8: Analytics, Public Accountability, CI/CD & Final Verification** — Chart.js/ECharts real-data dashboards, GitHub Actions CI, full documentation & acceptance audit.
