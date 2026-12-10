# Phase 3 & Phase 4 Pre-Implementation Audit

## 1. Verified Existing Foundation
- **Runtime**: PHP 8.4.28 (`gd` with JPEG/PNG/GIF enabled; WebP disabled), Laravel 13.46.0, MySQL 8.0, Redis 7, Nginx 1.27, Docker Compose (`app`, `nginx`, `mysql`, `redis`, `queue`, `scheduler`).
- **Baseline Tests**: `20 passed (98 assertions)` on `civicflow_test` MySQL 8.0 database.
- **Reusable Core**:
  - `municipalities`, `wards`, `departments`, `users`, `roles`, `permissions`, `audit_logs`.
  - Phase 2 `assets` (SRID 4326 spatial index), `asset_categories`, `GisService`.
  - `AuditLogger`, `EnsureRole`, `EnsurePermission`, `EnsureMunicipalityScope`, `EnsureMfaVerified`.
  - `local` private disk (`storage/app/private`) for private evidence & thumbnails.
  - Redis `queue` and `scheduler` containers active (`QUEUE_CONNECTION=redis`).

## 2. Missing Functionality (Phase 3 & Phase 4)
- **Phase 3 (Incident Intake & Evidence)**:
  - 14 incident categories + subcategories (`incident_categories`).
  - `incidents` with concurrent-safe unique reference (`CVF-YYYY-NNNNNN` via `incident_sequences` / transactional row lock), 14-state controlled lifecycle (`IncidentStatus`), `POINT` SRID 4326 spatial location, optional `asset_id`.
  - `incident_reports` (supports multiple citizen reports linked to a canonical incident), `incident_evidence` (private disk, MIME/dimension/size validation, thumbnails, audit trail), `incident_status_history` (append-only), `incident_comments` (public vs private `is_internal`), `incident_assignments`, `incident_feedback` (citizen resolution feedback).
  - Citizen Portal (6 views) & Municipal Staff Incident Management (list, details, filters, lifecycle actions).
- **Phase 4 (Duplicate Detection & Dynamic Risk Scoring)**:
  - `image_perceptual_hashes`, `duplicate_candidates`, `duplicate_reviews`, `incident_relationships` (canonical/related linking with cycle prevention).
  - `risk_factor_configurations` (configurable weights & bands per municipality), `risk_assessments`, `risk_assessment_factors`, `risk_score_history`.
  - Asynchronous Redis Queue Jobs (`ProcessIncidentEvidenceJob`, `DetectDuplicateIncidentsJob`, `EvaluateIncidentRiskJob`) with idempotency and retry safety.

## 3. Permissions to Add/Reuse
- **Existing**: `incident.report`, `incident.view`, `incident.view_own`, `incident.assign`, `incident.review_duplicates`, `incident.challenge_duplicate`, `incident.submit_feedback`.
- **New Granular Permissions**: `incident.validate`, `incident.manage_evidence`, `incident.add_internal_note`, `risk.view`, `risk.configure` (added in `RolesAndPermissionsSeeder` without duplicating existing permissions).
