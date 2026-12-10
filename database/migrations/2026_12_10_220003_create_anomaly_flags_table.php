<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('anomaly_flags', function (Blueprint $table) {
            $table->id();
            $table->string('reference_code', 32)->unique();
            $table->foreignId('municipality_id')->constrained('municipalities')->cascadeOnDelete();
            $table->string('anomaly_type', 64)->index();
            $table->string('severity', 32)->index();
            $table->string('subject_type');
            $table->unsignedBigInteger('subject_id');
            $table->decimal('risk_score', 5, 2);
            $table->text('description');
            $table->json('evidence_references')->nullable();
            $table->string('review_status', 32)->default('open')->index();
            $table->foreignId('assigned_auditor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('resolution_notes')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('detected_at')->useCurrent();
            $table->timestamps();

            $table->index(['municipality_id', 'review_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('anomaly_flags');
    }
};
