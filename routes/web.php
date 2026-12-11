<?php

use App\Http\Controllers\Alerts\EmergencyAlertController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\MfaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Finance\FinanceController;
use App\Http\Controllers\Incidents\CitizenIncidentController;
use App\Http\Controllers\Incidents\CommunityVerificationController;
use App\Http\Controllers\Incidents\DuplicateReviewController;
use App\Http\Controllers\Incidents\IncidentEvidenceController;
use App\Http\Controllers\Incidents\RiskAssessmentController;
use App\Http\Controllers\Incidents\StaffIncidentController;
use App\Http\Controllers\Infrastructure\AssetCategoryController;
use App\Http\Controllers\Infrastructure\AssetController;
use App\Http\Controllers\Infrastructure\AssetDocumentController;
use App\Http\Controllers\Infrastructure\AssetInspectionController;
use App\Http\Controllers\Infrastructure\AssetMaintenanceController;
use App\Http\Controllers\Infrastructure\GisController;
use App\Http\Controllers\Infrastructure\InfrastructureDashboardController;
use App\Http\Controllers\Intelligence\IntelligenceController;
use App\Http\Controllers\Operations\ContractorController;
use App\Http\Controllers\Operations\InspectionController;
use App\Http\Controllers\Operations\OfflinePwaController;
use App\Http\Controllers\Operations\WorkOrderController;
use App\Http\Controllers\PublicLandingController;
use App\Http\Controllers\Sla\SlaController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicLandingController::class, 'index'])->name('home');
Route::get('/transparency/expenditures', [FinanceController::class, 'publicTransparency'])->name('public.transparency');
Route::get('/alerts', [EmergencyAlertController::class, 'publicIndex'])->name('alerts.public');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.submit');

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'registerCitizen'])->name('register.submit');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // MFA Challenge & Setup
    Route::get('/mfa/challenge', [MfaController::class, 'showChallenge'])->name('mfa.challenge');
    Route::post('/mfa/challenge', [MfaController::class, 'verifyChallenge'])->name('mfa.verify');
    Route::get('/mfa/setup', [MfaController::class, 'showSetup'])->name('mfa.setup');
    Route::post('/mfa/enable', [MfaController::class, 'enable'])->name('mfa.enable');
    Route::post('/mfa/disable', [MfaController::class, 'disable'])->name('mfa.disable');

    // Protected Application Routes
    Route::middleware('mfa.verified')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('/super-admin/dashboard', [DashboardController::class, 'superAdmin'])
            ->middleware('role:super_admin')
            ->name('dashboard.super-admin');

        Route::get('/municipal-admin/dashboard', [DashboardController::class, 'municipalAdmin'])
            ->middleware(['role:municipal_admin,super_admin', 'municipality.scope'])
            ->name('dashboard.municipal-admin');

        Route::get('/department-head/dashboard', [DashboardController::class, 'departmentHead'])
            ->middleware(['role:department_head', 'municipality.scope'])
            ->name('dashboard.department-head');

        Route::get('/field-officer/dashboard', [DashboardController::class, 'fieldOfficer'])
            ->middleware(['role:field_officer', 'municipality.scope'])
            ->name('dashboard.field-officer');

        Route::get('/contractor/dashboard', [DashboardController::class, 'contractor'])
            ->middleware(['role:contractor', 'municipality.scope'])
            ->name('dashboard.contractor');

        Route::get('/citizen/dashboard', [DashboardController::class, 'citizen'])
            ->middleware(['role:citizen', 'municipality.scope'])
            ->name('dashboard.citizen');

        Route::get('/auditor/dashboard', [DashboardController::class, 'auditor'])
            ->middleware(['role:auditor,super_admin', 'permission:audit.view'])
            ->name('dashboard.auditor');

        Route::get('/municipalities/{municipality}', [DashboardController::class, 'showMunicipality'])
            ->middleware(['municipality.scope', 'permission:municipality.view'])
            ->name('municipalities.show');

        Route::post('/admin/users/{target}/roles', [DashboardController::class, 'assignRole'])
            ->middleware('permission:role.assign')
            ->name('admin.users.roles.assign');

        // Phase 2: Infrastructure Registry & GIS Digital Twin
        Route::prefix('infrastructure')->middleware(['municipality.scope', 'permission:asset.view'])->group(function () {
            Route::get('/dashboard', [InfrastructureDashboardController::class, 'index'])->name('infrastructure.dashboard');
            Route::get('/reports', [InfrastructureDashboardController::class, 'reports'])->name('infrastructure.reports');

            Route::get('/gis', [GisController::class, 'map'])->name('infrastructure.gis');
            Route::get('/gis/assets', [GisController::class, 'assetsData'])->name('infrastructure.gis.assets');
            Route::get('/gis/layers', [GisController::class, 'layersData'])->name('infrastructure.gis.layers');

            Route::get('/categories', [AssetCategoryController::class, 'index'])->name('infrastructure.categories.index');
            Route::post('/categories', [AssetCategoryController::class, 'store'])
                ->middleware('permission:category.manage')
                ->name('infrastructure.categories.store');

            Route::get('/inspections', [AssetInspectionController::class, 'index'])->name('infrastructure.inspections.index');
            Route::get('/maintenance', [AssetMaintenanceController::class, 'index'])->name('infrastructure.maintenance.index');

            Route::get('/assets', [AssetController::class, 'index'])->name('assets.index');
            Route::get('/assets/create', [AssetController::class, 'create'])
                ->middleware('permission:asset.manage')
                ->name('assets.create');
            Route::post('/assets', [AssetController::class, 'store'])
                ->middleware('permission:asset.manage')
                ->name('assets.store');
            Route::get('/assets/{asset}', [AssetController::class, 'show'])->name('assets.show');
            Route::get('/assets/{asset}/edit', [AssetController::class, 'edit'])
                ->middleware('permission:asset.manage')
                ->name('assets.edit');
            Route::put('/assets/{asset}', [AssetController::class, 'update'])
                ->middleware('permission:asset.manage')
                ->name('assets.update');
            Route::delete('/assets/{asset}', [AssetController::class, 'archive'])
                ->middleware('permission:asset.archive')
                ->name('assets.archive');

            Route::post('/assets/{asset}/inspections', [AssetInspectionController::class, 'store'])
                ->middleware('permission:inspection.create')
                ->name('assets.inspections.store');
            Route::post('/assets/{asset}/maintenance', [AssetMaintenanceController::class, 'store'])
                ->middleware('permission:maintenance.create')
                ->name('assets.maintenance.store');
            Route::post('/assets/{asset}/documents', [AssetDocumentController::class, 'store'])
                ->middleware('permission:asset.manage_documents')
                ->name('assets.documents.store');
            Route::get('/assets/{asset}/documents/{document}/download', [AssetDocumentController::class, 'download'])
                ->name('assets.documents.download');
        });

        // Phase 3: Citizen Incident Portal
        Route::prefix('citizen/incidents')->middleware(['municipality.scope'])->group(function () {
            Route::get('/', [CitizenIncidentController::class, 'index'])
                ->middleware('permission:incident.view_own')
                ->name('citizen.incidents.index');
            Route::get('/report', [CitizenIncidentController::class, 'create'])
                ->middleware('permission:incident.report')
                ->name('citizen.incidents.create');
            Route::post('/', [CitizenIncidentController::class, 'store'])
                ->middleware('permission:incident.report')
                ->name('citizen.incidents.store');
            Route::get('/{incident}', [CitizenIncidentController::class, 'show'])
                ->name('citizen.incidents.show');
            Route::post('/{incident}/evidence', [CitizenIncidentController::class, 'uploadEvidence'])
                ->name('citizen.incidents.evidence.store');
            Route::post('/{incident}/comments', [CitizenIncidentController::class, 'submitComment'])
                ->name('citizen.incidents.comments.store');
            Route::post('/{incident}/withdraw', [CitizenIncidentController::class, 'withdraw'])
                ->name('citizen.incidents.withdraw');
            Route::post('/{incident}/feedback', [CitizenIncidentController::class, 'storeFeedback'])
                ->middleware('permission:incident.submit_feedback')
                ->name('citizen.incidents.feedback.store');
        });

        // Phase 3: Municipal Staff Incident Management
        Route::prefix('incidents')->middleware(['municipality.scope', 'permission:incident.view'])->group(function () {
            Route::get('/', [StaffIncidentController::class, 'index'])->name('staff.incidents.index');
            Route::get('/map', [StaffIncidentController::class, 'map'])->name('staff.incidents.map');
            Route::get('/history', [StaffIncidentController::class, 'history'])->name('staff.incidents.history');
            Route::get('/{incident}', [StaffIncidentController::class, 'show'])->name('staff.incidents.show');
            Route::post('/{incident}/transition', [StaffIncidentController::class, 'transition'])
                ->middleware('permission:incident.validate')
                ->name('staff.incidents.transition');
            Route::post('/{incident}/assign', [StaffIncidentController::class, 'assign'])
                ->middleware('permission:incident.assign')
                ->name('staff.incidents.assign');
            Route::post('/{incident}/comments', [StaffIncidentController::class, 'storeComment'])
                ->name('staff.incidents.comments.store');
        });

        // Phase 4: Duplicate Detection Review & Dynamic Risk Scoring
        Route::prefix('intelligence')->middleware(['municipality.scope'])->group(function () {
            Route::get('/duplicates', [DuplicateReviewController::class, 'index'])
                ->middleware('permission:incident.review_duplicates')
                ->name('staff.duplicates.index');
            Route::get('/duplicates/{candidate}', [DuplicateReviewController::class, 'show'])
                ->middleware('permission:incident.review_duplicates')
                ->name('staff.duplicates.show');
            Route::post('/duplicates/{candidate}/review', [DuplicateReviewController::class, 'review'])
                ->middleware('permission:incident.review_duplicates')
                ->name('staff.duplicates.review');

            Route::get('/risk-queue', [RiskAssessmentController::class, 'queue'])
                ->middleware('permission:risk.view')
                ->name('staff.risk.queue');
            Route::get('/risk/{incident}', [RiskAssessmentController::class, 'show'])
                ->middleware('permission:risk.view')
                ->name('staff.risk.show');
            Route::post('/risk/{incident}/reassess', [RiskAssessmentController::class, 'reassess'])
                ->middleware('permission:incident.validate')
                ->name('staff.risk.reassess');
            Route::post('/risk/configuration', [RiskAssessmentController::class, 'updateConfiguration'])
                ->middleware('permission:risk.configure')
                ->name('staff.risk.configure');
        });

        // Private Incident Evidence Streaming & Deletion
        Route::middleware(['municipality.scope'])->group(function () {
            Route::get('/incident-evidence/{incident}/{evidence}', [IncidentEvidenceController::class, 'view'])
                ->name('incidents.evidence.view');
            Route::delete('/incident-evidence/{incident}/{evidence}', [IncidentEvidenceController::class, 'destroy'])
                ->middleware('permission:incident.manage_evidence')
                ->name('incidents.evidence.destroy');
        });

        // Phase 5: Field Inspections, Work Orders & Contractor Accountability
        Route::prefix('operations')->middleware(['municipality.scope'])->group(function () {
            Route::get('/inspections', [InspectionController::class, 'index'])->name('operations.inspections.index');
            Route::get('/inspections/create', [InspectionController::class, 'create'])->name('operations.inspections.create');
            Route::post('/inspections', [InspectionController::class, 'store'])->name('operations.inspections.store');
            Route::get('/inspections/{inspection}', [InspectionController::class, 'show'])->name('operations.inspections.show');
            Route::post('/inspections/{inspection}/submit', [InspectionController::class, 'submitFindings'])->name('operations.inspections.submit');
            Route::post('/inspections/{inspection}/review', [InspectionController::class, 'review'])->name('operations.inspections.review');

            Route::get('/work-orders', [WorkOrderController::class, 'index'])->name('operations.work-orders.index');
            Route::get('/work-orders/create', [WorkOrderController::class, 'create'])->name('operations.work-orders.create');
            Route::post('/work-orders', [WorkOrderController::class, 'store'])->name('operations.work-orders.store');
            Route::get('/work-orders/{workOrder}', [WorkOrderController::class, 'show'])->name('operations.work-orders.show');
            Route::post('/work-orders/{workOrder}/approve', [WorkOrderController::class, 'approve'])->name('operations.work-orders.approve');
            Route::post('/work-orders/{workOrder}/assign', [WorkOrderController::class, 'assign'])->name('operations.work-orders.assign');
            Route::post('/work-orders/{workOrder}/respond', [WorkOrderController::class, 'contractorRespond'])->name('operations.work-orders.respond');
            Route::post('/work-orders/{workOrder}/start', [WorkOrderController::class, 'start'])->name('operations.work-orders.start');
            Route::post('/work-orders/{workOrder}/evidence', [WorkOrderController::class, 'uploadEvidence'])->name('operations.work-orders.evidence');
            Route::post('/work-orders/{workOrder}/submit', [WorkOrderController::class, 'submitCompletion'])->name('operations.work-orders.submit');
            Route::post('/work-orders/{workOrder}/verify', [WorkOrderController::class, 'verify'])->name('operations.work-orders.verify');

            Route::get('/contractors', [ContractorController::class, 'index'])->name('operations.contractors.index');
            Route::get('/contractors/create', [ContractorController::class, 'create'])->name('operations.contractors.create');
            Route::post('/contractors', [ContractorController::class, 'store'])->name('operations.contractors.store');
            Route::get('/contractors/{contractor}', [ContractorController::class, 'show'])->name('operations.contractors.show');
            Route::post('/contractors/{contractor}/verify', [ContractorController::class, 'verify'])->name('operations.contractors.verify');
            Route::post('/contractors/{contractor}/recalculate', [ContractorController::class, 'recalculatePerformance'])->name('operations.contractors.recalculate');
        });

        // Phase 6: Financial Accountability & Autonomous SLA Management
        Route::prefix('finance')->middleware(['municipality.scope', 'permission:finance.view'])->group(function () {
            Route::get('/dashboard', [FinanceController::class, 'dashboard'])->name('finance.dashboard');
            Route::get('/budgets', [FinanceController::class, 'budgets'])->name('finance.budgets');
            Route::post('/budgets', [FinanceController::class, 'storeBudget'])->name('finance.budgets.store');
            Route::post('/budgets/{budget}/approve', [FinanceController::class, 'approveBudget'])->name('finance.budgets.approve');
            Route::get('/expenditures', [FinanceController::class, 'expenditures'])->name('finance.expenditures');
            Route::post('/expenditures', [FinanceController::class, 'storeExpenditure'])->name('finance.expenditures.store');
            Route::post('/expenditures/{expenditure}/approve', [FinanceController::class, 'approveExpenditure'])->name('finance.expenditures.approve');
            Route::post('/expenditures/{expenditure}/pay', [FinanceController::class, 'markPaid'])->name('finance.expenditures.pay');
        });

        Route::prefix('sla')->middleware(['municipality.scope', 'permission:sla.view'])->group(function () {
            Route::get('/dashboard', [SlaController::class, 'dashboard'])->name('sla.dashboard');
            Route::get('/policies', [SlaController::class, 'policies'])->name('sla.policies');
            Route::post('/policies', [SlaController::class, 'storePolicy'])->name('sla.policies.store');
            Route::get('/escalations', [SlaController::class, 'escalations'])->name('sla.escalations');
            Route::post('/trackings/{tracking}/pause', [SlaController::class, 'pauseTracking'])->name('sla.trackings.pause');
        });

        // Phase 7: Field Officer Offline PWA, Community Verification & Emergency Alerts
        Route::prefix('operations/pwa')->middleware(['municipality.scope', 'permission:pwa.sync'])->group(function () {
            Route::get('/', [OfflinePwaController::class, 'workspace'])->name('operations.pwa.workspace');
            Route::get('/tasks', [OfflinePwaController::class, 'tasks'])->name('operations.pwa.tasks');
            Route::post('/sync', [OfflinePwaController::class, 'sync'])->name('operations.pwa.sync');
        });

        Route::prefix('community-verification')->middleware(['permission:incident.submit_feedback'])->group(function () {
            Route::get('/', [CommunityVerificationController::class, 'index'])->name('community.verification.index');
            Route::post('/{incident}', [CommunityVerificationController::class, 'store'])
                ->middleware('throttle:20,1')
                ->name('community.verification.store');
        });

        Route::prefix('emergency-alerts')->middleware(['municipality.scope'])->group(function () {
            Route::get('/', [EmergencyAlertController::class, 'manage'])
                ->middleware('permission:alert.manage')
                ->name('alerts.manage');
            Route::post('/', [EmergencyAlertController::class, 'store'])
                ->middleware('permission:alert.publish')
                ->name('alerts.store');
            Route::post('/{alert}/acknowledge', [EmergencyAlertController::class, 'acknowledge'])
                ->middleware('permission:alert.acknowledge')
                ->name('alerts.acknowledge');
            Route::post('/{alert}/withdraw', [EmergencyAlertController::class, 'withdraw'])
                ->middleware('permission:alert.publish')
                ->name('alerts.withdraw');
        });

        // Phase 8: Predictive Maintenance, Resource Allocation, Anomaly Detection & Analytics
        Route::prefix('intelligence')->middleware(['municipality.scope'])->group(function () {
            Route::get('/predictive', [IntelligenceController::class, 'predictive'])
                ->middleware('permission:intelligence.view')
                ->name('intelligence.predictive');
            Route::post('/predictive/run', [IntelligenceController::class, 'runPredictive'])
                ->middleware('permission:intelligence.view')
                ->name('intelligence.predictive.run');

            Route::get('/allocations', [IntelligenceController::class, 'allocations'])
                ->middleware('permission:intelligence.view')
                ->name('intelligence.allocations');
            Route::post('/allocations/generate', [IntelligenceController::class, 'generateAllocations'])
                ->middleware('permission:allocation.approve')
                ->name('intelligence.allocations.generate');
            Route::post('/allocations/{recommendation}/decide', [IntelligenceController::class, 'decideAllocation'])
                ->middleware('permission:allocation.approve')
                ->name('intelligence.allocations.decide');

            Route::get('/anomalies', [IntelligenceController::class, 'anomalies'])
                ->middleware('permission:audit.view')
                ->name('intelligence.anomalies');
            Route::post('/anomalies/scan', [IntelligenceController::class, 'scanAnomalies'])
                ->middleware('permission:anomaly.review')
                ->name('intelligence.anomalies.scan');
            Route::post('/anomalies/{flag}/review', [IntelligenceController::class, 'reviewAnomaly'])
                ->middleware('permission:anomaly.review')
                ->name('intelligence.anomalies.review');

            Route::get('/analytics', [IntelligenceController::class, 'analytics'])
                ->middleware('permission:analytics.view')
                ->name('intelligence.analytics');
            Route::get('/analytics/export/csv', [IntelligenceController::class, 'exportCsv'])
                ->middleware('permission:analytics.export')
                ->name('intelligence.analytics.export.csv');
            Route::get('/analytics/export/print', [IntelligenceController::class, 'exportPrintReport'])
                ->middleware('permission:analytics.export')
                ->name('intelligence.analytics.export.print');
        });
    });
});
