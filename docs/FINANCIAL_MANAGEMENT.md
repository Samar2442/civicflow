# CIVICFLOW — Financial Management & Transparency

## Integer Minor-Currency Strategy
All monetary amounts (`approved_amount_cents`, `reserved_amount_cents`, `committed_amount_cents`, `spent_amount_cents`, `amount_cents`) are stored as 64-bit integers (`BIGINT`) representing minor currency units (cents/paise), eliminating floating-point rounding drift.

## Role & Approval Boundaries
- **Submitter/Approver Separation**: Budget creators cannot approve their own budgets; expenditure submitters cannot approve their own expenditures.
- **Contractor & Field Officer Restrictions**: Contractors cannot approve payments; Field Officers have no financial approval permissions (`finance.approve`).
- **Auditor Read-Only**: Auditors have read-only access via `BudgetPolicy` and `ExpenditurePolicy`.
- **Public Transparency**: `/transparency/expenditures` publishes approved/paid summaries with private `invoice_reference` and internal notes strictly redacted.
