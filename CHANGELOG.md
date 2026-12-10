# Changelog

## [0.4.0] - 2026-12-10
### Added
- Phase 5: Field Inspections (`inspections`, `inspection_evidence`, `inspection_status_history`), Contractor Registry & Performance (`contractors`, `contractor_documents`, `contractor_performance`, `contractor_performance_history`), Work Orders (`work_orders`, `work_order_status_history`, `work_order_approvals`, `work_order_evidence`), separation-of-duties policies, and rework verification loop.
- Phase 6: Ledger-backed Financial Accountability (`budget_categories`, `budgets`, `budget_transactions`, `expenditures`, `financial_approvals`), Autonomous SLA Engine (`sla_policies`, `municipal_holidays`, `sla_trackings`, `sla_events`, `sla_escalations`, `sla_exceptions`), `EvaluateSlaDeadlinesJob` scheduled every 5 minutes, `CivicFlowOperationalNotification`, and Unified Operational Accountability Timeline.

## [0.3.0] - 2026-12-10
### Added
- Phase 3: Citizen Incident Intake & Evidence Management (`incident_categories`, `incident_sequences`, `incidents`, `incident_reports`, `incident_evidence`, `incident_status_history`, `incident_comments`, `incident_assignments`, `incident_feedback`), `IncidentPolicy`, `IncidentLifecycleService`, `IncidentEvidenceService`, `IncidentService`, Citizen & Staff portals.
- Phase 4: Intelligent Duplicate Detection & Dynamic Risk Scoring (`image_perceptual_hashes`, `duplicate_candidates`, `duplicate_reviews`, `incident_relationships`, `risk_factor_configurations`, `risk_assessments`, `risk_assessment_factors`, `risk_score_history`), `PerceptualHashService`, `TextSimilarityService`, `DuplicateDetectionService`, `RiskScoringService`, `ProcessIncidentIntelligenceJob` (Redis), and Staff Review UI.

## [0.2.0] - 2026-12-10
### Added
- Phase 2: Infrastructure Registry & GIS Digital Twin (`asset_categories`, `assets` with MySQL 8.0 `POINT` SRID 4326 spatial index, `asset_condition_histories`, `asset_inspections`, `asset_maintenance_histories`, `asset_documents`).
- `AssetPolicy`, `AssetService`, `AssetInspectionService`, `AssetMaintenanceService`, `AssetDocumentService`, and `GisService`.
- 10 Bootstrap 5.3 infrastructure views including interactive Leaflet.js + MarkerCluster GIS Digital Twin map and Chart.js reports.
- Comprehensive Phase 2 feature & security tests covering lifecycle, spatial/coordinate validation, isolation, and GIS authorization.

## [0.1.0] - 2026-12-10
### Added
- Phase 0: Git initialization, Docker Compose stack (PHP 8.4-FPM, Nginx 1.27, MySQL 8.0, Redis 7, Queue, Scheduler), Laravel 13.46.0, Sanctum, and PHPUnit configuration.
- Phase 1: Core governance schema (`municipalities`, `wards`, `departments`, `users`, `roles`, `permissions`, `role_permissions`, `user_roles`, `audit_logs`), 7 roles with granular permissions, `AuditLogger`, `MfaService`, `UserRoleService`, Policies, Middleware, Bootstrap 5.3 role dashboards, and automated RBAC/security/MFA tests.
