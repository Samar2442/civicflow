# CIVICFLOW — Infrastructure Registry Architecture

## Overview
The Infrastructure Registry maintains a permanent, auditable inventory of municipal public assets across 12 standardized categories, enforcing municipality and department isolation via Laravel Policies and `EnsureMunicipalityScope`.

## Asset Categories (12 Seeded)
`RDS` Roads and streets, `BRG` Bridges and culverts, `STL` Streetlights, `DRN` Drainage systems, `WTR` Public water pipelines, `BLD` Public buildings, `PRK` Parks and playgrounds, `TLT` Public toilets, `WST` Waste-management facilities, `TRF` Traffic infrastructure, `ELC` Public electrical infrastructure, `OTH` Other municipal infrastructure.

## Lifecycle & Condition States
- **Conditions (`AssetCondition`)**: `excellent`, `good`, `fair`, `poor`, `critical`.
- **Operational Statuses (`AssetStatus`)**: `planned`, `under_construction`, `operational`, `under_maintenance`, `temporarily_unavailable`, `retired`.

## Historical Immutability
- `asset_code` is permanent and cannot be altered after creation.
- Condition and status transitions append rows to `asset_condition_histories`.
- Inspections (`asset_inspections`) and maintenance records (`asset_maintenance_histories`) are append-only historical logs.
- Supporting documents and photographs (`asset_documents`) are stored on the private `local` disk (`storage/app/private`) and served only through `AssetPolicy::viewDocument`.
