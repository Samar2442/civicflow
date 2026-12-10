<?php

namespace App\Jobs;

use App\Services\SlaService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class EvaluateSlaDeadlinesJob implements ShouldBeUnique, ShouldQueue
{
    use InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public array $backoff = [15, 60, 120];

    public function uniqueId(): string
    {
        return 'evaluate-sla-deadlines';
    }

    public function handle(SlaService $slaService): void
    {
        $slaService->evaluateAllTrackings();
    }
}
