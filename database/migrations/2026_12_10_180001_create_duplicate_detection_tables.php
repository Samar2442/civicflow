<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('image_perceptual_hashes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('incident_evidence_id')->unique()->constrained('incident_evidence')->cascadeOnDelete();
            $table->foreignId('incident_id')->constrained('incidents')->cascadeOnDelete();
            $table->string('algorithm', 32)->default('dhash_64');
            $table->char('hash_hex', 16)->index();
            $table->boolean('is_generic_warning')->default(false);
            $table->timestamp('computed_at')->useCurrent();
        });

        Schema::create('duplicate_candidates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('municipality_id')->constrained('municipalities')->cascadeOnDelete();
            $table->foreignId('incident_id')->constrained('incidents')->cascadeOnDelete();
            $table->foreignId('candidate_incident_id')->constrained('incidents')->cascadeOnDelete();
            $table->decimal('total_score', 5, 2)->index();
            $table->string('confidence_band', 32)->index();
            $table->decimal('geo_score', 5, 2)->default(0);
            $table->decimal('category_score', 5, 2)->default(0);
            $table->decimal('text_score', 5, 2)->default(0);
            $table->decimal('image_score', 5, 2)->default(0);
            $table->decimal('time_score', 5, 2)->default(0);
            $table->decimal('distance_meters', 10, 2)->nullable();
            $table->json('matching_reasons')->nullable();
            $table->string('status', 32)->default('pending')->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->unique(['incident_id', 'candidate_incident_id'], 'duplicate_pair_unique');
            $table->index(['municipality_id', 'status']);
        });

        Schema::create('duplicate_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('duplicate_candidate_id')->constrained('duplicate_candidates')->cascadeOnDelete();
            $table->foreignId('municipality_id')->constrained('municipalities')->cascadeOnDelete();
            $table->foreignId('reviewer_id')->constrained('users')->restrictOnDelete();
            $table->string('decision', 32);
            $table->text('reason');
            $table->timestamp('reviewed_at')->useCurrent();
        });

        Schema::create('incident_relationships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('municipality_id')->constrained('municipalities')->cascadeOnDelete();
            $table->foreignId('source_incident_id')->constrained('incidents')->cascadeOnDelete();
            $table->foreignId('target_incident_id')->constrained('incidents')->cascadeOnDelete();
            $table->string('relationship_type', 32);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['source_incident_id', 'target_incident_id', 'relationship_type'], 'incident_rel_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incident_relationships');
        Schema::dropIfExists('duplicate_reviews');
        Schema::dropIfExists('duplicate_candidates');
        Schema::dropIfExists('image_perceptual_hashes');
    }
};
