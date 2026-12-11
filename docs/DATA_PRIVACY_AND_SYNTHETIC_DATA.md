# Data Privacy & Synthetic Data Policy

1. **No Real Personal Data**: All 250 KMA demo citizen accounts and 50 field officer / 25 contractor accounts use reserved `@example.test` email domains and synthetic non-routable contractor identifiers (`DEMO-EXT-XXXX`). Citizen phone fields remain `null`.
2. **Public Endpoint Privacy**: All `/api/public/metropolitan/*` endpoints exclude citizen emails, phone numbers, internal staff comments, and private evidence files.
3. **Clear Synthetic Labeling**: The landing page displays `DEMO ENVIRONMENT — SYNTHETIC DATA` whenever demo records are active, and the footer states that displayed synthetic data does not represent official government statistics.
4. **MFA & RBAC Preservation**: Demo seeding does not disable administrative MFA (`EnsureMfaVerified`) or RBAC policies.
