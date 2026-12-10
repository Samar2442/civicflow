<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_maintenance_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained('assets')->cascadeOnDelete();
            $table->foreignId('municipality_id')->constrained('municipalities')->cascadeOnDelete();
            $table->foreignId('department_id')->constrained('departments')->restrictOnDelete();
            $table->foreignId('contractor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('maintenance_type', 64)->index();
            $table->text('description');
            $table->date('started_at')->index();
            $table->date('completed_at')->nullable();
            $table->decimal('cost', 15, 2)->nullable();
            $table->timestamps();

            $table->index(['municipality_id', 'asset_id']);
            $table->index(['contractor_user_id', 'asset_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_maintenance_histories');
    }
};
