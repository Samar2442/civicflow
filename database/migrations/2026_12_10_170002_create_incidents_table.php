<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('incident_sequences', function (Blueprint $table) {
            $table->unsignedSmallInteger('year')->primary();
            $table->unsignedBigInteger('last_number')->default(0);
        });

        Schema::create('incidents', function (Blueprint $table) {
            $table->id();
            $table->string('reference_code', 32)->unique();
            $table->foreignId('municipality_id')->constrained('municipalities')->cascadeOnDelete();
            $table->foreignId('ward_id')->constrained('wards')->restrictOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->foreignId('category_id')->constrained('incident_categories')->restrictOnDelete();
            $table->string('subcategory', 100)->nullable();
            $table->foreignId('asset_id')->nullable()->constrained('assets')->nullOnDelete();
            $table->foreignId('reporter_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('canonical_incident_id')->nullable()->constrained('incidents')->nullOnDelete();

            $table->string('title');
            $table->text('description');
            $table->string('status', 48)->default('submitted')->index();
            $table->string('priority_level', 32)->default('moderate')->index();
            $table->decimal('risk_score', 5, 2)->nullable()->index();

            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->geometry('location', subtype: 'point', srid: 4326);
            $table->string('address')->nullable();

            $table->timestamp('observed_at')->nullable();
            $table->string('reporter_phone', 30)->nullable();
            $table->string('reporter_email')->nullable();
            $table->boolean('consent_accepted')->default(true);
            $table->boolean('is_duplicate')->default(false)->index();

            $table->timestamp('submitted_at')->nullable()->index();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['municipality_id', 'status']);
            $table->index(['municipality_id', 'ward_id']);
            $table->index(['municipality_id', 'department_id']);
            $table->index(['municipality_id', 'category_id']);
            $table->index(['reporter_id', 'status']);
            $table->spatialIndex('location');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incidents');
        Schema::dropIfExists('incident_sequences');
    }
};
