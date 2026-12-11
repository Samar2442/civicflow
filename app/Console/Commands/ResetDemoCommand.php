<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ResetDemoCommand extends Command
{
    protected $signature = 'civicflow:reset-demo {--force : Confirm demo-only deletion}';

    protected $description = 'Safely remove synthetic KMA demo records without touching core or production data';

    public function handle(): int
    {
        if (! app()->environment(['local', 'development', 'demo', 'testing']) && ! config('app.demo_mode', false)) {
            $this->error('Refusing to reset demo data outside local/demo/testing environments.');

            return self::FAILURE;
        }

        if (! $this->option('force') && ! $this->confirm('Remove all records marked is_demo_data=true and KMA demo municipalities?')) {
            return self::INVALID;
        }

        DB::transaction(function () {
            // Remove child operational records tagged as demo data in safe FK order
            $demoIncidentIds = DB::table('incidents')->where('is_demo_data', true)->pluck('id');
            if ($demoIncidentIds->isNotEmpty()) {
                DB::table('community_verifications')->whereIn('incident_id', $demoIncidentIds)->delete();
                DB::table('sla_trackings')->whereIn('incident_id', $demoIncidentIds)->delete();
                DB::table('risk_assessments')->whereIn('incident_id', $demoIncidentIds)->delete();
                DB::table('incident_evidence')->whereIn('incident_id', $demoIncidentIds)->delete();
            }

            $demoAssetIds = DB::table('assets')->where('is_demo_data', true)->pluck('id');
            if ($demoAssetIds->isNotEmpty()) {
                DB::table('asset_maintenance_histories')->whereIn('asset_id', $demoAssetIds)->delete();
            }

            foreach (['expenditures', 'budgets', 'emergency_alerts', 'work_orders', 'inspections', 'incidents', 'assets', 'contractors'] as $table) {
                DB::table($table)->where('is_demo_data', true)->delete();
            }

            $demoUserIds = DB::table('users')->where('is_demo_data', true)->pluck('id');
            if ($demoUserIds->isNotEmpty()) {
                DB::table('user_roles')->whereIn('user_id', $demoUserIds)->delete();
                DB::table('users')->whereIn('id', $demoUserIds)->delete();
            }

            $demoMunIds = DB::table('municipalities')->whereIn('dataset_type', ['kma_demo', 'synthetic_placeholder'])->pluck('id');
            if ($demoMunIds->isNotEmpty()) {
                DB::table('departments')->whereIn('municipality_id', $demoMunIds)->delete();
                DB::table('wards')->whereIn('municipality_id', $demoMunIds)->delete();
                DB::table('municipalities')->whereIn('id', $demoMunIds)->delete();
            }
        });

        Cache::forget('landing.metropolitan.overview');
        Cache::forget('landing.metropolitan.analytics');
        $this->info('Synthetic KMA demo dataset removed safely; core records preserved.');

        return self::SUCCESS;
    }
}
