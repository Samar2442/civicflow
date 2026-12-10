# CIVICFLOW Deployment Guide

## Prerequisites
- Docker Desktop / Docker Engine with Docker Compose v2
- Ports `8080` (Nginx HTTP), `3306` (MySQL 8.0), and `6379` (Redis 7) available

## Container Architecture
`docker-compose.yml` orchestrates 6 services:
1. `civicflow_app` — PHP 8.4-FPM with Laravel 13
2. `civicflow_nginx` — Nginx web server on port `8080`
3. `civicflow_mysql` — MySQL 8.0 primary & `civicflow_test` databases
4. `civicflow_redis` — Redis 7 for cache, sessions, and queues
5. `civicflow_queue` — Laravel Redis queue worker (`php artisan queue:work redis`)
6. `civicflow_scheduler` — Laravel Scheduler (`php artisan schedule:work`) running `EvaluateSlaDeadlinesJob` every 5 minutes

## Deployment Steps
1. Copy `.env.example` to `.env` and configure `APP_KEY`, `DB_*`, and `REDIS_*`.
2. Start the stack:
   ```powershell
   docker compose up -d --build
   ```
3. Run migrations and seeders:
   ```powershell
   docker compose exec -T app php artisan migrate --force
   docker compose exec -T app php artisan db:seed --class=RolesAndPermissionsSeeder
   docker compose exec -T app php artisan db:seed --class=AssetCategorySeeder
   docker compose exec -T app php artisan db:seed --class=IncidentCategorySeeder
   ```
4. Verify scheduler & routes:
   ```powershell
   docker compose exec -T app php artisan schedule:list
   docker compose exec -T app php artisan route:list
   ```
