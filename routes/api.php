<?php

use App\Http\Controllers\PublicLandingController;
use Illuminate\Support\Facades\Route;

Route::prefix('public/metropolitan')
    ->middleware('throttle:60,1')
    ->group(function () {
        Route::get('/overview', [PublicLandingController::class, 'overview'])->name('api.public.metropolitan.overview');
        Route::get('/municipalities', [PublicLandingController::class, 'municipalities'])->name('api.public.metropolitan.municipalities');
        Route::get('/infrastructure', [PublicLandingController::class, 'infrastructure'])->name('api.public.metropolitan.infrastructure');
        Route::get('/incidents/statistics', [PublicLandingController::class, 'incidentStatistics'])->name('api.public.metropolitan.incidents.statistics');
        Route::get('/risk-distribution', [PublicLandingController::class, 'riskDistribution'])->name('api.public.metropolitan.risk');
        Route::get('/emergency-alerts', [PublicLandingController::class, 'emergencyAlerts'])->name('api.public.metropolitan.alerts');
        Route::get('/analytics', [PublicLandingController::class, 'analytics'])->name('api.public.metropolitan.analytics');
        Route::get('/gis', [PublicLandingController::class, 'gisExplorer'])->name('api.public.metropolitan.gis');
    });
