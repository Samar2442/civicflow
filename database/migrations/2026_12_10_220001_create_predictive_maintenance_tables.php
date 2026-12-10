<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_failure_predictions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->unique()->constrained('assets')->cascadeOnDelete();
            $table->foreignId('municipality_id')->constrained('municipalities')->cascadeOnDelete();
            $table->decimal('failure_recurrence_score', 5, 2)->default(0);
            $table->string('maintenance_priority', 32)->default('low')->index();
            $table->string('risk_trend', 32)->default('insufficient_data');
            $table->string('confidence_level', 32)->default('insufficient_data');
            $table->text('data_sufficiency_note');
            $table->json('contributing_factors');
            $table->unsignedInteger('data_period_days')->default(365);
            $table->timestamp('calculated_at')->useCurrent();
            $table->timestamps();
        });

        Schema::create('asset_prediction_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained('assets')->cascadeOnDelete();
            $table->decimal('failure_recurrence_score', 5, 2);
            $table->string('maintenance_priority', 32);
            $table->string('confidence_level', 32);
            $table->json('contributing_factors');
            $table->timestamp('recorded_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_prediction_history');
        Schema::dropIfExists('asset_failure_predictions');
    }
};
