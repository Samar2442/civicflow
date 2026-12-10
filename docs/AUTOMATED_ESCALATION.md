# CIVICFLOW — Automated Escalation & Notifications

## Scheduled Execution
`routes/console.php` schedules `EvaluateSlaDeadlinesJob` (`->everyFiveMinutes()->withoutOverlapping()`) executed by `civicflow_scheduler` and processed by the Redis `civicflow_queue` worker.

## Idempotent Escalation Ladder
- **Level 1**: Field Officer
- **Level 2**: Department Head
- **Level 3**: Municipal Administrator
- **Level 4**: Super Admin

Each escalation writes a unique `idempotency_key` (`sla-escalate-{tracking_id}-lvl-{level}`) in `sla_events` and a `sla_escalations` record, preventing duplicate escalations or duplicate `CivicFlowOperationalNotification` dispatches on job retries.

## Audited Exceptions
Authorized administrators (`sla.exception`) can pause an SLA timer via `SlaService::pauseWithException()`, recording an `sla_exceptions` row and an `sla.paused` audit log.
