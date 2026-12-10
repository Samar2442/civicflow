# Phase 5 & Phase 6 Pre-Implementation Audit

## 1. Existing Verified Foundation
- **Runtime**: PHP 8.4.28, Laravel 13.46.0, MySQL 8.0, Redis 7, Nginx 1.27, Docker Compose (`app`, `nginx`, `mysql`, `redis`, `queue`, `scheduler`).
- **Existing Tables**:
  - Phase 1: `municipalities`, `wards`, `departments`, `users`, `roles`, `permissions`, `role_permissions`, `user_roles`, `audit_logs`, `personal_access_tokens`.
  - Phase 2: `asset_categories`, `assets`, `asset_condition_histories`, `asset_inspections` (periodic asset condition checks), `asset_maintenance_histories`, `asset_documents`.
  - Phase 3 & 4: `incident_categories`, `incident_sequences`, `incidents`, `incident_reports`, `incident_evidence`, `incident_status_history`, `incident_comments`, `incident_assignments`, `incident_feedback`, `image_perceptual_hashes`, `duplicate_candidates`, `duplicate_reviews`, `incident_relationships`, `risk_factor_configurations`, `risk_assessments`, `risk_assessment_factors`, `risk_score_history`.
- **Missing Tables**:
  - `notifications` table (standard Laravel UUID notifications table) has not been migrated yet.
  - No `inspections` (incident field inspections), `work_orders`, `contractors`, `budgets`, `expenditures`, or `sla_*` tables exist yet.
- **Scheduler**: `routes/console.php` currently only contains the default `inspire` command; `civicflow_scheduler` container is running `php artisan schedule:work`.

## 2. Phase 5 & Phase 6 Schema Plan (No Duplication)
- **Phase 5**:
  - `inspections`, `inspection_evidence` (incident-linked field inspections with 8 lifecycle states and separation of duties; distinct from Phase 2's periodic `asset_inspections`).
  - `contractors`, `contractor_performance`, `contractor_performance_history`.
  - `work_orders`, `work_order_status_history`, `work_order_approvals`, `work_order_evidence`.
- **Phase 6**:
  - `budget_categories`, `budgets`, `budget_revisions`, `budget_transactions` (ledger-style minor currency units `BIGINT` to eliminate floating-point errors).
  - `expenditures`, `financial_approvals`, `contractor_payments`.
  - `sla_policies`, `municipal_holidays`, `sla_trackings`, `sla_events`, `sla_escalations`, `sla_exceptions`.
  - `notifications` (Laravel standard database notifications).

## 3. Security & Separation-of-Duties Plan
- Inspectors cannot approve their own inspections (`inspector_id !== reviewed_by`).
- Work order creators cannot approve their own work orders (`created_by !== approved_by`).
- Contractors cannot assign work to themselves, cannot approve/verify their own work, and can only access work orders assigned to their `contractor_id`.
- Field Officers cannot approve financial budgets or expenditures (`finance.approve` restricted to Municipal Admin / authorized roles).
- Auditors remain strictly read-only across all operational, financial, and SLA tables.
- Financial reservations use `DB::transaction()` + `lockForUpdate()` on `budgets` + immutable `budget_transactions` ledger rows.

## 4. Execution Sequence
1. Complete Phase 5 (Migrations, Enums, Models, Permissions, Services, Controllers, Blade UI, Phase 5 Tests) and verify tests pass.
2. Complete Phase 6 (Financial Ledger, Budget/Expenditure/Payment workflows, SLA Engine, Escalation & Redis Notifications/Scheduler, Operational Accountability Timeline, Blade UI, Phase 6 Tests) and verify complete test suite.
