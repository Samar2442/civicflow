<?php

use App\Jobs\EvaluateSlaDeadlinesJob;
use App\Services\SlaService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('sla:evaluate', function (SlaService $slaService) {
    $summary = $slaService->evaluateAllTrackings();
    $this->info('SLA evaluation complete: ' . json_encode($summary));
})->purpose('Evaluate active incident SLA deadlines and trigger autonomous escalations');

Schedule::job(new EvaluateSlaDeadlinesJob())
    ->everyFiveMinutes()
    ->withoutOverlapping();
