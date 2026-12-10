# CIVICFLOW — GIS Digital Twin Architecture

## Spatial Storage & Coordinate Reference System
- **Coordinate System**: WGS84 (`SRID 4326`).
- **Database Columns**: `assets.latitude` (`DECIMAL(10,7)`), `assets.longitude` (`DECIMAL(10,7)`), and `assets.location` (`POINT SRID 4326 NOT NULL` with a MySQL 8.0 `SPATIAL INDEX`).
- **Nearby Queries**: `GisService::findNearbyAssets` uses MySQL 8.0 `ST_Distance_Sphere(assets.location, ST_SRID(POINT(?, ?), 4326))` for spherical meter-accurate proximity queries.

## Frontend GIS Stack
- **Map Engine**: `Leaflet 1.9.4` with OpenStreetMap tiles.
- **Clustering**: `Leaflet.markercluster 1.5.3` for dense municipal asset clusters.
- **Data Endpoint**: `GET /infrastructure/gis/assets` (`GisController::assetsData`), protected by `auth`, `mfa.verified`, `municipality.scope`, and `permission:asset.view`.
- **Marker Styling**: Outer border reflects category color; inner fill reflects `AssetCondition` severity (`#198754` Excellent, `#0d6efd` Good, `#ffc107` Fair, `#fd7e14` Poor, `#dc3545` Critical).
