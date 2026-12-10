<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_inspections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained('assets')->cascadeOnDelete();
            $table->foreignId('municipality_id')->constrained('municipalities')->cascadeOnDelete();
            $table->foreignId('inspector_id')->constrained('users')->restrictOnDelete();
            $table->timestamp('inspected_at')->index();
            $table->string('condition_rating', 32);
            $table->text('notes');
            $table->text('recommended_action')->nullable();
            $table->date('follow_up_date')->nullable();
            $table->timestamps();

            $table->index(['municipality_id', 'asset_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_inspections');
    }
};
