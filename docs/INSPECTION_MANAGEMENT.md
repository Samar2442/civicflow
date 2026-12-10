# CIVICFLOW — Field Inspection Management

## Workflow & Separation of Duties
1. Accepted incidents are scheduled for inspection (`InspectionService::schedule`) and assigned to a Field Officer (`scheduled` &rarr; `assigned`).
2. The Field Officer submits observed condition, safety assessment, damage severity, recommended action, estimated repair cost (in integer minor currency units), and private photographic evidence (`awaiting_review`).
3. An authorized Department Head reviews the inspection (`approved`, `rejected`, or `reinspection_required`).
4. **Separation of Duties**: `InspectionPolicy::review` and `InspectionService::review` strictly prohibit inspectors from approving their own inspections (`inspector_id !== reviewed_by`).
5. Approved inspections advance the incident to `work_order_pending` and preserve an append-only `inspection_status_history`.
