<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resource_allocation_recommendations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('municipality_id')->constrained('municipalities')->cascadeOnDelete();
            $table->foreignId('incident_id')->constrained('incidents')->cascadeOnDelete();
            $table->unsignedBigInteger('original_department_id')->nullable();
            $table->unsignedBigInteger('recommended_department_id')->nullable();
            $table->unsignedBigInteger('recommended_officer_id')->nullable();
            $table->foreign('original_department_id', 'res_alloc_orig_dept_fk')->references('id')->on('departments')->nullOnDelete();
            $table->foreign('recommended_department_id', 'res_alloc_rec_dept_fk')->references('id')->on('departments')->nullOnDelete();
            $table->foreign('recommended_officer_id', 'res_alloc_rec_off_fk')->references('id')->on('users')->nullOnDelete();
            $table->text('rationale');
            $table->json('factors');
            $table->string('approval_status', 32)->default('pending')->index();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->text('decision_reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resource_allocation_recommendations');
    }
};
