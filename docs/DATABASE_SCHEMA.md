# CIVICFLOW Database Schema Overview

CIVICFLOW runs on **MySQL 8.0** with strict foreign keys, composite indexes, integer minor currency units (`*_minor`), and WGS84 (SRID 4326) spatial coordinates.

## Core Governance & RBAC (Phase 1)
- `municipalities`, `wards`, `departments`
- `users`, `roles`, `permissions`, `role_permission`, `user_role`
- `audit_logs`

## Infrastructure Registry & GIS (Phase 2)
- `asset_categories`, `assets`, `asset_documents`, `asset_inspections`, `asset_maintenance_history`, `asset_condition_history`

## Citizen Intake, Duplicate Detection & Risk Scoring (Phases 3–4)
- `incident_categories`, `incidents`, `incident_evidence`, `incident_status_history`, `incident_comments`, `citizen_feedback`
- `duplicate_candidates`, `duplicate_reviews`
- `risk_policies`, `risk_assessments`, `risk_score_history`

## Operations, Contractors, Finance & SLA (Phases 5–6)
- `contractors`, `contractor_municipality`, `contractor_performance`
- `inspections`, `work_orders`, `work_order_evidence`, `work_order_approvals`
- `budgets`, `budget_reservations`, `expenditures`
- `sla_policies`, `sla_trackings`, `sla_escalations`

## Community Intelligence & Field PWA (Phase 7)
- `offline_sync_operations` — Client UUID idempotency key, operation type, entity reference, payload, retry count, server acknowledgment
- `community_verifications` — Unique `(incident_id, user_id)` constraint, verification status, comments, IP address
- `emergency_alerts`, `emergency_alert_deliveries` — Targeted ward/municipality alerts and delivery logs

## Predictive Intelligence, Allocation & Anomaly Detection (Phase 8)
- `asset_failure_predictions`, `asset_prediction_history` — Explainable recurrence scores, trend, confidence/data sufficiency, contributing factors
- `resource_allocation_recommendations` — Department/officer recommendations with human approval workflow (`pending|approved|rejected`)
- `anomaly_flags` — Rule-based risk indicators, evidence references, auditor review workflow
