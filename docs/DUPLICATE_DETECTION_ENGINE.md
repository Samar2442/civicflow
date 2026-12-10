# CIVICFLOW — Intelligent Duplicate Detection Engine

## Multi-Signal Scoring (0–100)
`DuplicateDetectionService` evaluates incoming incidents against unresolved incidents in the same municipality within the category's `duplicate_window_hours` and `proximity_related_meters` (`ST_Distance_Sphere`):

| Signal | Default Weight | Method |
|---|---:|---|
| Geographic proximity | 35% | `<=20m` (100), `<=50m` (75), `<=100m` (40) |
| Category similarity | 20% | Exact subcategory (100), same category (80), same `asset_id` (60) |
| Text similarity | 20% | `TextSimilarityService` (normalized tokens, stopword removal, Jaccard + `similar_text`) |
| Image similarity | 20% | `PerceptualHashService` (64-bit dHash Hamming similarity; generic/solid images flagged & excluded) |
| Time proximity | 5% | Linear decay over category `duplicate_window_hours` |

## Confidence Bands & Human Review
- `0–39`: Low, `40–59`: Possible, `60–79`: Strong, `80–100`: Very Strong.
- **No Auto-Rejection**: High scores queue candidates in `duplicate_candidates` for authorized staff review (`DuplicateReviewController`).
- **Cycle Prevention & Preservation**: Confirming a duplicate sets `canonical_incident_id` and `is_duplicate = true`, creates an `incident_relationships` record, walks the canonical chain to prevent cycles/self-links, and preserves the original `incident_reports` and `incident_evidence`.
