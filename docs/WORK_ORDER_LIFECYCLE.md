# CIVICFLOW — Work Order Lifecycle

## Controlled 13-State Workflow (`WorkOrderLifecycleService`)
`draft` &rarr; `pending_approval` &rarr; `approved` / `awaiting_assignment` &rarr; `assigned` &rarr; `accepted_by_contractor` &rarr; `in_progress` (&harr; `on_hold`) &rarr; `work_submitted` &rarr; `under_verification` &rarr; `completed` (or `rework_required` / `cancelled`).

## Safeguards
- **Creator/Approver Separation**: `WorkOrderPolicy::approve` prevents work order creators from approving their own work orders.
- **Verified Contractor Gate**: Only `verified` contractors in the same municipality can be assigned.
- **Rework Loop**: Rejected verification increments `rework_count` and transitions to `rework_required` while preserving all prior evidence and history.
- **Completion Side-Effects**: Verified completion updates `AssetMaintenanceHistory` (if linked to an asset), transitions the incident to `resolved`, and triggers `ContractorPerformanceService::recalculate`.
