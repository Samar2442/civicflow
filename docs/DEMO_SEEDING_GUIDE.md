# CIVICFLOW Demo Seeding & Reset Guide

## Seeding the Kolkata Metropolitan Area Demo Dataset
Run inside the Docker `app` container:
```powershell
docker compose exec -T app php artisan civicflow:seed-demo --ansi
```
This runs `Database\Seeders\DemoEnvironmentSeeder` deterministically (`mt_srand(20261211)`) and clears cached landing overview/analytics keys. It is safe to re-run (`updateOrCreate` prevents duplicate reference codes).

## Safely Resetting Demo Data
To remove only synthetic KMA demo records (`is_demo_data = true` and `dataset_type IN ('kma_demo', 'synthetic_placeholder')`) while preserving core/production records:
```powershell
docker compose exec -T app php artisan civicflow:reset-demo --force
```
`civicflow:reset-demo` refuses to execute outside `local`, `development`, `demo`, or `testing` environments unless `APP_DEMO_MODE=true` is explicitly configured.
