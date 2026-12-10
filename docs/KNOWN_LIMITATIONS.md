# CIVICFLOW Known Limitations & Future Roadmap

1. **Offline PWA Background Sync**: Standard Background Sync API (`SyncManager`) is not uniformly supported across all browsers (e.g., Safari/Firefox). CIVICFLOW provides an explicit manual **Sync Queued** fallback in the Field Officer PWA workspace using IndexedDB (`civicflow_offline_db`) so field officers can reliably synchronize queued findings on any browser.
2. **Predictive Maintenance**: Currently uses an explainable deterministic statistical model over historical incidents, inspections, maintenance records, asset condition, and asset age. Assets with fewer than 2 historical records explicitly display `"Insufficient historical data for reliable prediction."` rather than fabricating ML predictions.
3. **PDF Export**: Printable accountability reports render a print-optimized HTML view (`window.print()` / Save as PDF) rather than requiring a heavy headless Chromium or external PDF binary in the container.
4. **WebP Image Processing**: Container PHP GD supports JPEG, PNG, and GIF; WebP perceptual hashing falls back gracefully when GD WebP support is absent.
5. **SMS Gateway**: Emergency alert delivery tracking is implemented in `emergency_alert_deliveries`; external SMS dispatch requires configuring a provider driver in `.env`.
