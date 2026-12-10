<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->string('asset_code', 48)->unique();
            $table->foreignId('municipality_id')->constrained('municipalities')->cascadeOnDelete();
            $table->foreignId('ward_id')->constrained('wards')->restrictOnDelete();
            $table->foreignId('department_id')->constrained('departments')->restrictOnDelete();
            $table->foreignId('category_id')->constrained('asset_categories')->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();

            $table->string('name');
            $table->text('description')->nullable();
            $table->string('address')->nullable();

            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->geometry('location', subtype: 'point', srid: 4326);

            $table->date('installation_date')->nullable();
            $table->string('ownership_type', 64)->default('municipal');
            $table->string('owner_name')->nullable();

            $table->string('condition', 32)->default('good')->index();
            $table->string('operational_status', 32)->default('operational')->index();

            $table->decimal('estimated_replacement_cost', 15, 2)->nullable();
            $table->timestamp('last_inspection_at')->nullable();
            $table->date('next_inspection_at')->nullable()->index();

            $table->string('warranty_provider')->nullable();
            $table->date('warranty_expires_at')->nullable();
            $table->boolean('is_public')->default(true)->index();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['municipality_id', 'ward_id']);
            $table->index(['municipality_id', 'department_id']);
            $table->index(['municipality_id', 'category_id']);
            $table->spatialIndex('location');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assets');
    }
};
