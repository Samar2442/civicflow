<?php

namespace App\Console\Commands;

use Database\Seeders\DemoEnvironmentSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class SeedDemoCommand extends Command
{
    protected $signature = 'civicflow:seed-demo';

    protected $description = 'Seed the Kolkata Metropolitan Area (KMA) synthetic demonstration dataset';

    public function handle(): int
    {
        $this->info('Seeding CIVICFLOW Kolkata Metropolitan Area (KMA) demo dataset...');
        $this->call('db:seed', ['--class' => DemoEnvironmentSeeder::class, '--force' => true]);
        Cache::forget('landing.metropolitan.overview');
        Cache::forget('landing.metropolitan.analytics');
        $this->info('Kolkata Metropolitan demo dataset seeded successfully.');

        return self::SUCCESS;
    }
}
