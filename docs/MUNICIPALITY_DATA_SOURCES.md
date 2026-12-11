# Municipality Data Sources & Verification Status

## Source Attribution
- **Primary Reference**: Kolkata Metropolitan Development Authority (KMDA) & West Bengal Department of Urban Development and Municipal Affairs (WBUD&MA) Urban Local Body Directory.
- **Verified KMA Local Bodies**: 42 entries (4 Municipal Corporations, 1 Notified Area Authority, 37 Municipalities) tagged `verification_status = official_verified` and `dataset_type = kma_demo`.
- **Synthetic Demonstration Placeholders**: 8 entries (`SYN-KMA-01` .. `SYN-KMA-08`) tagged `verification_status = synthetic_demo` and `dataset_type = synthetic_placeholder` to satisfy the 50-ULB demonstration target without inventing official local-body names.

## Geographic & Boundary Disclaimer
- Official municipal boundary GeoJSON polygons are **not** bundled in this repository.
- Approximate center coordinates (`center_latitude`, `center_longitude`) are used solely to display approximate coverage nodes in the GIS Explorer, and are explicitly labeled as approximate demonstration coverage rather than official administrative boundaries.
