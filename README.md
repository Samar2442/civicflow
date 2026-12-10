# CIVICFLOW — Intelligent Public Infrastructure Management & Accountability Platform

CIVICFLOW is an enterprise-grade, modular-monolith municipal infrastructure monitoring, incident management, maintenance coordination, contractor accountability, and financial transparency platform built with **Laravel 13**, **PHP 8.4**, **MySQL 8.0**, **Redis 7**, **Nginx**, **Bootstrap 5.3**, and **Docker Compose**.

## Current Status
- **Phase 0**: Complete (Git, Docker Compose, Laravel 13, MySQL 8.0, Redis 7, Sanctum, PHPUnit).
- **Phase 1**: Complete (Municipalities, Wards, Departments, Users, 7 Roles, Granular Permissions, RBAC Policies/Gates/Middleware, Municipality Isolation, Administrative TOTP MFA, AuditLogger, Role Dashboards, and Security Tests).
- **Phase 2**: Complete (Infrastructure Asset Registry across 12 categories, MySQL 8.0 SRID 4326 spatial indexing, Inspection & Maintenance History, Private Document Vault, Leaflet.js + MarkerCluster GIS Digital Twin, 10 UI views, and full Phase 2 test suite).
- **Phase 3**: Complete (Citizen Incident Intake across 14 categories, concurrent-safe `CVF-YYYY-NNNNNN` references, 14-state controlled lifecycle, private evidence vault with GD thumbnails, Citizen & Municipal Staff incident portals).
- **Phase 4**: Complete (Multi-signal Duplicate Complaint Detection with 64-bit dHash perceptual image hashing, cycle-safe canonical linking, Explainable 6-factor Dynamic Risk Scoring Engine, Redis queue `ProcessIncidentIntelligenceJob`, and staff review UI).
- **Phase 5**: Complete (Field Inspections with separation of duties, 13-state Work Order Lifecycle, Contractor Registry & Verification, Evidence-based Work Verification & Rework Loop, and Explainable 6-factor Contractor Performance Scorecards).
- **Phase 6**: Complete (Integer minor-currency Budget Ledger with `lockForUpdate()`, Expenditure & Payment Approvals, Redacted Public Transparency, Working-hours & Holiday-aware SLA Engine, Idempotent Escalations & Notifications, Laravel Scheduler + Redis Queue, and Unified 17-stage Accountability Timeline).

## Quick Start (Docker)

```bash
cp .env.example .env
docker compose up -d --build
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
```

Application URL: `http://localhost:8080`

## Running Tests

```bash
docker compose exec app php artisan test
```

## Implemented User Roles
1. `super_admin` — Super Admin
2. `municipal_admin` — Municipal Administrator
3. `department_head` — Department Head
4. `field_officer` — Field Officer
5. `contractor` — Contractor
6. `citizen` — Citizen
7. `auditor` — Auditor (strictly read-only)
