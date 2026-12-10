# CIVICFLOW — Autonomous SLA Engine

## Policy Resolution & Deadlines (`SlaService`)
Policies (`sla_policies`) are resolved by specificity (`municipality` + `department` + `incident_category` + `priority_level`), falling back to platform defaults (`Critical`: 15m/4h, `Very High`: 1h/24h, `High`: 4h/72h, `Moderate`: 24h/7d, `Low`: 72h/15d).

## Working Hours & Holiday Calculations
When `working_hours_only = true`, `SlaService::calculateDeadline()` converts the start timestamp to `$policy->timezone`, skips weekends and `municipal_holidays` dates, advances only within `[work_start_hour, work_end_hour]`, and converts the resulting deadline back to UTC.

## Timer Integrity
Reassigning an incident to another department or officer does **not** reset `sla_trackings.started_at`, `response_due_at`, or `resolution_due_at`.
