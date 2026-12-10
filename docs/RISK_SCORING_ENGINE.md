# CIVICFLOW — Dynamic Infrastructure Risk Scoring Engine

## Formula & Configurable Weights
`RiskScoringService` computes an explainable deterministic score (0–100) using `RiskFactorConfiguration` weights (configurable per municipality by authorized admins with `risk.configure`):

$$\text{Risk Score} = (\text{Safety} \times 0.30) + (\text{Public Impact} \times 0.20) + (\text{Location} \times 0.15) + (\text{Duration} \times 0.10) + (\text{Emergency} \times 0.15) + (\text{Vulnerability} \times 0.10)$$

## Classification Bands
- `0–19`: **Low** (Normal maintenance queue)
- `20–39`: **Moderate** (Standard operational queue)
- `40–59`: **High** (Prioritized assignment recommended)
- `60–79`: **Very High** (Urgent departmental attention required)
- `80–100`: **Critical** (Immediate human review and emergency escalation recommended — never auto-dispatches)

## Missing Data & Auditability
- Missing inputs (e.g., unlinked `asset_id`, absent `address`, or missing `observed_at`) are never silently zeroed; they receive documented conservative baselines (`35`, `40`, `25`) and generate explicit `missing_data_warnings`.
- Every assessment stores 6 `risk_assessment_factors` rows, `calculation_version`, and appends to `risk_score_history`.
