# CIVICFLOW Testing Guide

## Running the Automated Test Suite
Tests run inside the Docker `app` container against the dedicated MySQL 8.0 `civicflow_test` database using `RefreshDatabase`.

```powershell
docker compose exec -T app php artisan test --ansi
```

To run specific phase test suites:
```powershell
docker compose exec -T app php artisan test tests/Feature/Phase7CommunityAndPwaTest.php --ansi
docker compose exec -T app php artisan test tests/Feature/Phase8IntelligenceAndE2ETest.php --ansi
```

## Latest Verified Full Suite Run
- **Command**: `docker compose exec -T app php artisan test --ansi`
- **Result**: **47 passed (283 assertions)**, 0 failures, 0 skipped (Duration: 122.82s).
- **Covered Suites**:
  - `Unit\DuplicateAndRiskUnitTest`, `Unit\ExampleTest`
  - `Feature\ExampleTest`, `Feature\RbacAndRoleDashboardsTest`, `Feature\SecurityAndIsolationTest`, `Feature\MfaSecurityTest`
  - `Feature\InfrastructureRegistryTest`, `Feature\InfrastructureSecurityAndGisTest`
  - `Feature\Phase3IncidentIntakeTest`, `Feature\Phase4DuplicateDetectionTest`, `Feature\Phase4RiskScoringTest`
  - `Feature\Phase5OperationsTest`, `Feature\Phase6FinancialTest`, `Feature\Phase6SlaTest`
  - `Feature\Phase7CommunityAndPwaTest`, `Feature\Phase8IntelligenceAndE2ETest`
