# CIVICFLOW — Controlled Incident Lifecycle

All incident status changes are enforced server-side by `IncidentLifecycleService::transition()` and `IncidentStatus::canTransitionTo()`. Direct arbitrary status updates via HTTP are rejected.

## States (14)
`draft` &rarr; `submitted` &rarr; `under_validation` &rarr; `duplicate_review` &rarr; `accepted` &rarr; `assigned` &rarr; `inspection_pending` &rarr; `work_order_pending` &rarr; `in_progress` &rarr; `resolved` &rarr; `awaiting_citizen_verification` &rarr; `closed` (or `reopened` / `rejected`).

## Audit & History
Every transition runs inside `DB::transaction()`, updates lifecycle timestamps (`submitted_at`, `resolved_at`, `closed_at`), appends an immutable `incident_status_history` row, and logs an `incident.status_changed` audit event.
