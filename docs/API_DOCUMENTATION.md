# CIVICFLOW HTTP & JSON Endpoints Reference

## Authentication & Dashboards
- `GET /login`, `POST /login` — Session login (rate-limited)
- `GET /register`, `POST /register` — Citizen registration
- `GET /dashboard` — Role-specific operational dashboard

## Infrastructure Registry & GIS Digital Twin
- `GET /infrastructure/dashboard` — Infrastructure overview
- `GET /infrastructure/assets`, `POST /infrastructure/assets`, `GET /infrastructure/assets/{asset}` — Asset CRUD & details
- `GET /infrastructure/gis` — Interactive Leaflet.js Digital Twin map
- `GET /infrastructure/gis/assets` — JSON spatial asset feed (filterable by `category_id`, `ward_id`, `condition`, `search`, bbox)
- `GET /infrastructure/gis/layers` — JSON multi-layer feed (`incidents`, `critical_zones`, `emergency_alerts`, `completed_work_orders`)

## Citizen Portal, Incidents & Community Verification
- `GET /citizen/incidents`, `GET /citizen/incidents/report`, `POST /citizen/incidents` — Citizen incident intake
- `GET /community-verification` — Eligible resolved/awaiting-verification incidents
- `POST /community-verification/{incident}` — Submit community verification (`still_exists`, `repair_complete`, `incomplete_repair`, `poor_quality`)

## Emergency Alerts
- `GET /alerts` — Public emergency alert board
- `GET /emergency-alerts` — Staff emergency alert operations console
- `POST /emergency-alerts` — Publish alert (`permission:alert.publish`)
- `POST /emergency-alerts/{alert}/acknowledge` — Acknowledge alert (`permission:alert.acknowledge`)
- `POST /emergency-alerts/{alert}/withdraw` — Withdraw alert with reason (`permission:alert.publish`)

## Operations, Field PWA & Contractors
- `GET /operations/pwa` — Field Officer Offline PWA Workspace
- `GET /operations/pwa/tasks` — JSON assigned inspection tasks for IndexedDB caching
- `POST /operations/pwa/sync` — Batch idempotent offline sync (`operations[].client_uuid`, `operation_type`, `entity_id`, `payload`)
- `GET /operations/inspections`, `GET /operations/work-orders`, `GET /operations/contractors` — Operations consoles

## Finance & Autonomous SLA
- `GET /finance/dashboard`, `GET /finance/budgets`, `GET /finance/expenditures` — Financial accountability
- `GET /transparency/expenditures` — Public sanitized expenditure summary
- `GET /sla/dashboard`, `GET /sla/policies`, `GET /sla/escalations` — SLA monitoring

## Intelligence & Accountability Analytics
- `GET /intelligence/predictive`, `POST /intelligence/predictive/run` — Predictive failure indicators
- `GET /intelligence/allocations`, `POST /intelligence/allocations/generate`, `POST /intelligence/allocations/{recommendation}/decide` — Smart resource allocation & approval
- `GET /intelligence/anomalies`, `POST /intelligence/anomalies/scan`, `POST /intelligence/anomalies/{flag}/review` — Anomaly flags & auditor triage
- `GET /intelligence/analytics`, `GET /intelligence/analytics/export/csv`, `GET /intelligence/analytics/export/print` — Live KPIs & sanitized exports
