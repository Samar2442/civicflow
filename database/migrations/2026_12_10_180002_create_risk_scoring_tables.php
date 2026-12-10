<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('risk_factor_configurations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('municipality_id')->nullable()->unique()->constrained('municipalities')->cascadeOnDelete();
            $table->json('weights');
            $table->json('bands');
            $table->json('duplicate_weights');
            $table->string('version', 32)->default('v1.0');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('risk_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('incident_id')->constrained('incidents')->cascadeOnDelete();
            $table->foreignId('municipality_id')->constrained('municipalities')->cascadeOnDelete();
            $table->foreignId('configuration_id')->nullable()->constrained('risk_factor_configurations')->nullOnDelete();
            $table->decimal('final_score', 5, 2)->index();
            $table->string('classification', 32)->index();
            $table->string('calculation_version', 32);
            $table->string('trigger_event', 64);
            $table->json('missing_data_warnings')->nullable();
            $table->foreignId('assessed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('assessed_at')->useCurrent()->index();
            $table->timestamps();

            $table->index(['incident_id', 'assessed_at']);
        });

        Schema::create('risk_assessment_factors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('risk_assessment_id')->constrained('risk_assessments')->cascadeOnDelete();
            $table->string('factor_key', 64);
            $table->string('factor_label', 100);
            $table->decimal('weight', 5, 4);
            $table->decimal('raw_score', 5, 2);
            $table->decimal('weighted_score', 5, 2);
            $table->boolean('is_missing_data')->default(false);
            $table->text('explanation');
        });

        Schema::create('risk_score_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('incident_id')->constrained('incidents')->cascadeOnDelete();
            $table->foreignId('risk_assessment_id')->constrained('risk_assessments')->cascadeOnDelete();
            $table->decimal('previous_score', 5, 2)->nullable();
            $table->decimal('new_score', 5, 2);
            $table->string('previous_classification', 32)->nullable();
            $table->string('new_classification', 32);
            $table->string('trigger_event', 64);
            $table->timestamp('recorded_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('risk_score_history');
        Schema::dropIfExists('risk_assessment_factors');
        Schema::dropIfExists('risk_assessments');
        Schema::dropIfExists('risk_factor_configurations');
    }
};
