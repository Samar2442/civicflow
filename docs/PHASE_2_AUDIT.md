# Phase 2 Audit — Infrastructure Registry & GIS Digital Twin

## 1. Existing Functionality (Phase 0 & Phase 1)
- **Runtime**: PHP 8.4.28, Laravel 13.46.0, MySQL 8.0, Redis 7, Nginx 1.27, Docker Compose (`app`, `nginx`, `mysql`, `redis`, `queue`, `scheduler`).
- **Database Tables**: `municipalities`, `wards`, `departments`, `users`, `roles`, `permissions`, `role_permissions`, `user_roles`, `audit_logs`, `personal_access_tokens`, `sessions`, `cache`, `jobs`.
- **RBAC & Security**:
  - 7 roles (`super_admin`, `municipal_admin`, `department_head`, `field_officer`, `contractor`, `citizen`, `auditor`) and 33 permissions already seeded in `RolesAndPermissionsSeeder`.
  - Existing asset-related permissions: `asset.view`, `asset.manage`, `asset.update_condition`, `inspection.create`.
  - Policies: `MunicipalityPolicy`, `DepartmentPolicy`, `UserPolicy`, `AuditLogPolicy`.
  - Middleware: `EnsureRole` (`role`), `EnsurePermission` (`permission`), `EnsureMunicipalityScope` (`municipality.scope`), `EnsureMfaVerified` (`mfa.verified`).
  - `AuditLogger` service for immutable audit records.
  - `local` filesystem disk configured to `storage/app/private` for secure private file storage.
- **Baseline Tests**: 11 passed (48 assertions) against `civicflow_test` MySQL 8.0 database.

## 2. Missing Functionality for Phase 2
- **Asset Categories**: 12 standardized municipal infrastructure categories.
- **Infrastructure Asset Registry**: Permanent unique `asset_code`, lifecycle status (`planned`, `under_construction`, `operational`, `under_maintenance`, `temporarily_unavailable`, `retired`), condition (`excellent`, `good`, `fair`, `poor`, `critical`), geographic coordinates (`latitude`, `longitude`, MySQL `POINT` SRID 4326 with spatial index), ownership, warranty, replacement cost, inspection dates.
- **Asset History & Evidence**: `asset_condition_histories`, `asset_inspections`, `asset_maintenance_histories`, `asset_documents` (private storage with authorized download).
- **GIS Digital Twin**: Interactive Leaflet.js + MarkerCluster map, category/condition styling, ward/category/condition/search filters, nearby assets query, list/map toggle, asset detail drawer.
- **Frontend Pages**: Sidebar navigation + 10 enterprise Blade views (Infrastructure Dashboard, Asset Registry, Add Asset, Asset Details, Edit Asset, GIS Map, Inspection History, Maintenance History, Asset Categories, Asset Reports).

## 3. Required Database Changes
1. `asset_categories`: `id`, `name`, `slug` (unique), `code` (unique), `icon`, `marker_color`, `default_sla_hours`, `description`, `is_active`, `timestamps`.
2. `assets`: `id`, `asset_code` (unique, permanent), `municipality_id` FK, `ward_id` FK, `department_id` FK, `category_id` FK, `created_by` FK, `name`, `description`, `latitude` DECIMAL(10,7), `longitude` DECIMAL(10,7), `location` POINT SRID 4326 NOT NULL (with `SPATIAL INDEX`), `address`, `installation_date`, `ownership_type`, `owner_name`, `condition`, `operational_status`, `estimated_replacement_cost` DECIMAL(15,2), `last_inspection_at`, `next_inspection_at`, `warranty_provider`, `warranty_expires_at`, `is_public` boolean, `timestamps`, `softDeletes`.
3. `asset_condition_histories`: `id`, `asset_id` FK, `changed_by` FK, `previous_condition`, `new_condition`, `previous_status`, `new_status`, `reason`, `recorded_at`.
4. `asset_inspections`: `id`, `asset_id` FK, `municipality_id` FK, `inspector_id` FK, `inspected_at`, `condition_rating`, `notes`, `recommended_action`, `follow_up_date`, `timestamps`.
5. `asset_maintenance_histories`: `id`, `asset_id` FK, `municipality_id` FK, `department_id` FK, `contractor_user_id` nullable FK, `recorded_by` FK, `maintenance_type`, `description`, `started_at`, `completed_at`, `cost` DECIMAL(15,2) nullable, `timestamps`.
6. `asset_documents`: `id`, `asset_id` FK, `municipality_id` FK, `uploaded_by` FK, `documentable_type` nullable, `documentable_id` nullable, `document_type` (before_photo, after_photo, inspection_photo, maintenance_evidence, blueprint, warranty, other), `title`, `disk`, `path`, `original_name`, `mime_type`, `size_bytes`, `is_public`, `timestamps`.

## 4. Potential Conflicts & Mitigations
- **MySQL 8.0 Spatial Index**: `SPATIAL INDEX` requires the `POINT` column to be `NOT NULL` with explicit `SRID 4326`. We will populate `ST_SRID(POINT(longitude, latitude), 4326)` in `AssetService` on create/update and include a `spatialIndex('location')`.
- **Contractor & Citizen Isolation**:
  - `Contractor` can only view assets linked to their assigned `asset_maintenance_histories` (`contractor_user_id = $user->id`) and cannot view financial replacement costs or private non-assigned documents.
  - `Citizen` can only view `is_public = true` assets with public fields (no `estimated_replacement_cost`, no private documents, no internal inspector notes).
  - `Auditor` has strict read-only access across their municipality (or all if Super Admin).
- **Permission Reuse**: Reuse `asset.view`, `asset.manage`, `asset.update_condition`, `inspection.create`, `finance.view` and add granular permissions `asset.archive`, `asset.view_financial`, `asset.manage_documents`, `maintenance.create`, `category.manage` in `RolesAndPermissionsSeeder`.

## 5. Implementation Plan
1. Create Phase 2 migrations and run on `civicflow` and `civicflow_test`.
2. Create Enums (`AssetCondition`, `AssetStatus`, `AssetDocumentType`), Models, Factories, and Seeders (12 categories + clearly marked demo assets).
3. Update `RolesAndPermissionsSeeder` and create `AssetPolicy`, `AssetInspectionPolicy`, `AssetMaintenancePolicy`, `AssetDocumentPolicy`.
4. Implement `AssetService` (permanent code generation, spatial point sync, condition history tracking, archival), `AssetInspectionService`, `AssetMaintenanceService`, `AssetDocumentService`, and `GisService` (bounding box, filters, nearby Haversine/ST_Distance_Sphere).
5. Implement thin Controllers, FormRequests, and Routes with `municipality.scope` and `mfa.verified`.
6. Build shared sidebar layout + 10 Bootstrap 5.3 Blade views + Leaflet.js GIS Digital Twin map + Chart.js report charts.
7. Write and execute all 15+ Phase 2 automated tests alongside Phase 1 tests.
8. Update documentation and produce `docs/PHASE_2_COMPLETION_REPORT.md`.
