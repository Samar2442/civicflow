# CIVICFLOW — Contractor Accountability & Performance

## Verification Lifecycle
Contractors are registered (`CTR-YYYY-NNNNNN`) in `pending_verification` and must be explicitly verified (`verified`, `rejected`, `suspended`, `expired`) by an authorized administrator (`contractor.verify`). Contractors are never automatically suspended based solely on score.

## Explainable Performance Scorecard (`ContractorPerformanceService`)
Calculated strictly from actual completed work orders:
- **On-time completion**: 25%
- **Work quality**: 30%
- **Rework frequency**: 15%
- **Evidence compliance** (before + after photos present): 10%
- **Complaint recurrence**: 10%
- **Inspection outcome**: 10%

Every recalculation updates `contractor_performance` and appends a snapshot to `contractor_performance_history`.
