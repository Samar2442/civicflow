<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\MfaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Incidents\CitizenIncidentController;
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
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('welcome'))->name('home');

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
    });
});
