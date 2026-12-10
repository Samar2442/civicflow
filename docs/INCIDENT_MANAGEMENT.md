# CIVICFLOW — Incident Management & Evidence Architecture

## Citizen Incident Intake
- **Categories**: 14 standardized municipal incident categories (`incident_categories`) with configurable subcategories, proximity thresholds, and duplicate time windows.
- **Reference Generation**: `CVF-YYYY-NNNNNN` generated inside a MySQL `DB::transaction()` using `SELECT ... FOR UPDATE` on `incident_sequences` to guarantee uniqueness under concurrent submissions.
- **Spatial Support**: Every incident stores `latitude`, `longitude`, and `location` (`POINT SRID 4326` with `SPATIAL INDEX`), without requiring an `asset_id` so unregistered infrastructure issues can be reported.

## Private Evidence Management (`IncidentEvidenceService`)
- Supported MIME types: `image/jpeg`, `image/png`, `image/webp`, `application/pdf`, `video/mp4` (max 15 MB per file, up to 5 files per upload).
- Files are stored on the private `local` disk (`storage/app/private/incidents/{municipality_id}/{incident_id}/{uuid}.{ext}`), never exposed via public URLs.
- Image dimensions are extracted and 320px JPEG/PNG thumbnails are generated via PHP GD (WebP gracefully skips thumbnailing when GD WebP support is absent).
- All uploads and soft-deletions are recorded in `audit_logs`.
