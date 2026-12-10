<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('community_verifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('incident_id')->constrained('incidents')->cascadeOnDelete();
            $table->foreignId('municipality_id')->constrained('municipalities')->cascadeOnDelete();
            $table->foreignId('citizen_id')->constrained('users')->restrictOnDelete();
            $table->string('verification_status', 32)->index();
            $table->text('notes')->nullable();
            $table->string('evidence_path')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('submitted_at')->useCurrent();
            $table->timestamps();

            $table->unique(['incident_id', 'citizen_id'], 'community_verification_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('community_verifications');
    }
};
