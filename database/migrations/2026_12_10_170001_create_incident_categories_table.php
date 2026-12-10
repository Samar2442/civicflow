<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('incident_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug', 80)->unique();
            $table->string('code', 16)->unique();
            $table->json('subcategories')->nullable();
            $table->unsignedInteger('default_sla_hours')->default(48);
            $table->unsignedInteger('proximity_same_meters')->default(20);
            $table->unsignedInteger('proximity_nearby_meters')->default(50);
            $table->unsignedInteger('proximity_related_meters')->default(100);
            $table->unsignedInteger('duplicate_window_hours')->default(72);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incident_categories');
    }
};
