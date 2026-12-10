# CIVICFLOW — Security Architecture

## Enforced Controls (Phase 1)
- **Server-Side RBAC**: All routes and domain operations enforce `EnsureRole`, `EnsurePermission`, and Laravel `Policies`/`Gates`.
- **Municipality Isolation**: `EnsureMunicipalityScope` middleware and model policies prevent cross-municipality horizontal access for all non-Super Admin roles.
- **Self-Role Modification Guard**: `UserPolicy::manageRoles` and `UserRoleService` explicitly block any user (including Super Admins) from modifying their own roles or permissions.
- **Privilege Escalation Prevention**: Non-Super Admins cannot assign `super_admin` or assign roles outside their municipality.
- **Administrative TOTP MFA**: Implemented using `pragmarx/google2fa` and `bacon/bacon-qr-code` with encrypted secrets (`encrypted` cast), encrypted one-time recovery codes, and `EnsureMfaVerified` middleware.
- **Immutable Audit Trail**: `AuditLogger` persists security-sensitive events (`auth.*`, `mfa.*`, `user.role_*`, `asset.*`) with actor, municipality, IP address, and user agent.
- **Asset & Document Isolation**: `AssetPolicy` enforces municipality, department-head, contractor-assignment, and citizen public-only visibility; private documents and photographs are stored on the `local` disk (`storage/app/private`) and served only through `AssetDocumentController::download`.
- **Financial Redaction**: `estimated_replacement_cost` and maintenance `cost` are gated by `asset.view_financial` (`AssetPolicy::viewFinancial`).
- **Rate Limiting**: `login` (10/min per email+IP) and `api` (60/min) limiters configured in `AppServiceProvider`.
