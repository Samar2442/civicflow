# CIVICFLOW Security Audit

## 1. Authentication & Administrative MFA
- Session-based authentication via Laravel's built-in session guard with Redis session storage.
- Administrative roles (`super_admin`, `municipal_admin`, `department_head`, `auditor`) enforce MFA setup & verification (`EnsureMfaVerified` middleware).
- Rate limiting (`throttle:login`) on authentication endpoints and `throttle:20,1` on community verification submissions.

## 2. Role-Based Access Control (RBAC) & Separation of Duties
- Seven system roles (`super_admin`, `municipal_admin`, `department_head`, `field_officer`, `contractor`, `citizen`, `auditor`) mapped to granular permissions in `RolesAndPermissionsSeeder`.
- Every route and controller action enforces server-side `permission:*` middleware and Laravel Policies.
- Separation of duties:
  - Contractors cannot approve or verify their own work orders or payments.
  - Field Officers cannot approve financial expenditures or budgets.
  - Auditors remain read-only on operational & financial mutations, while holding `anomaly.review` for investigative flag triage.
  - Users cannot modify their own roles or permissions.
  - Critical resource allocation recommendations (`ResourceAllocationService`) and community verifications (`CommunityVerificationService`) require authorized human decision/closure rather than auto-mutating critical incidents.

## 3. Municipality & Citizen Data Isolation
- `EnforceMunicipalityScope` (`municipality.scope`) middleware and service/controller query scoping prevent cross-municipality IDOR access.
- Citizens can only view their own private incident reports, comments, and evidence (`IncidentPolicy`, `IncidentService::scopeForUser`).
- Internal staff notes (`is_internal = true`) are filtered out from citizen views and sanitized CSV exports.
- Sensitive evidence files and asset documents are stored on private disks and served only via authorized controller download routes.

## 4. Offline PWA Synchronization Security
- `OfflineSyncService::process()` validates `client_uuid` idempotency keys, enforces ownership (`inspector_id === $user->id`), and verifies `municipality_id` matching before delegating to `InspectionService::submitFindings()`.
- Conflicting or unauthorized offline sync operations are recorded with `sync_status = failed` and rejected without mutating server state.

## 5. Audit Logging
- `AuditLogger` records security, lifecycle, financial, emergency alert, anomaly review, allocation decision, and sanitized analytics export events into `audit_logs`.
