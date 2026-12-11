<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('municipalities', function (Blueprint $table) {
            $table->string('district', 80)->nullable()->after('region')->index();
            $table->string('local_body_type', 48)->nullable()->after('district')->index();
            $table->unsignedSmallInteger('verified_ward_count')->nullable()->after('local_body_type');
            $table->decimal('center_latitude', 10, 7)->nullable()->after('verified_ward_count');
            $table->decimal('center_longitude', 10, 7)->nullable()->after('center_latitude');
            $table->string('official_reference', 255)->nullable()->after('center_longitude');
            $table->string('verification_status', 32)->default('official_verified')->after('official_reference')->index();
            $table->string('dataset_type', 32)->default('core')->after('verification_status')->index();
            $table->timestamp('last_verified_at')->nullable()->after('dataset_type');
        });

        $demoTables = [
            'users',
            'assets',
            'incidents',
            'work_orders',
            'inspections',
            'emergency_alerts',
            'contractors',
            'budgets',
            'expenditures',
        ];

        foreach ($demoTables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->boolean('is_demo_data')->default(false)->index();
            });
        }
    }

    public function down(): void
    {
        $demoTables = [
            'users',
            'assets',
            'incidents',
            'work_orders',
            'inspections',
            'emergency_alerts',
            'contractors',
            'budgets',
            'expenditures',
        ];

        foreach ($demoTables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropColumn('is_demo_data');
            });
        }

        Schema::table('municipalities', function (Blueprint $table) {
            $table->dropColumn([
                'district',
                'local_body_type',
                'verified_ward_count',
                'center_latitude',
                'center_longitude',
                'official_reference',
                'verification_status',
                'dataset_type',
                'last_verified_at',
            ]);
        });
    }
};
