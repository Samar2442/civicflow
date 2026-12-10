<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('work_orders', function (Blueprint $table) {
            $table->id();
            $table->string('reference_code', 32)->unique();
            $table->foreignId('incident_id')->constrained('incidents')->cascadeOnDelete();
            $table->foreignId('asset_id')->nullable()->constrained('assets')->nullOnDelete();
            $table->foreignId('inspection_id')->nullable()->constrained('inspections')->nullOnDelete();
            $table->foreignId('municipality_id')->constrained('municipalities')->cascadeOnDelete();
            $table->foreignId('ward_id')->constrained('wards')->restrictOnDelete();
            $table->foreignId('department_id')->constrained('departments')->restrictOnDelete();
            $table->foreignId('contractor_id')->nullable()->constrained('contractors')->nullOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->unsignedBigInteger('budget_id')->nullable()->index();

            $table->string('title');
            $table->text('description');
            $table->text('scope_of_work')->nullable();
            $table->string('priority', 32)->default('moderate')->index();
            $table->string('status', 32)->default('draft')->index();

            $table->bigInteger('estimated_cost_cents')->default(0);
            $table->bigInteger('approved_cost_cents')->nullable();
            $table->bigInteger('actual_cost_cents')->nullable();

            $table->date('planned_start_date')->nullable();
            $table->date('expected_completion_date')->nullable();
            $table->timestamp('actual_started_at')->nullable();
            $table->timestamp('actual_completed_at')->nullable();

            $table->json('required_materials')->nullable();
            $table->json('required_equipment')->nullable();
            $table->text('completion_notes')->nullable();
            $table->json('material_usage')->nullable();
            $table->boolean('contractor_declaration')->default(false);
            $table->unsignedInteger('rework_count')->default(0);

            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('verification_notes')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['municipality_id', 'status']);
            $table->index(['contractor_id', 'status']);
            $table->index(['department_id', 'status']);
        });

        Schema::create('work_order_status_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_order_id')->constrained('work_orders')->cascadeOnDelete();
            $table->foreignId('acted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('previous_status', 32)->nullable();
            $table->string('new_status', 32);
            $table->string('reason')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('recorded_at')->useCurrent()->index();
        });

        Schema::create('work_order_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_order_id')->constrained('work_orders')->cascadeOnDelete();
            $table->foreignId('municipality_id')->constrained('municipalities')->cascadeOnDelete();
            $table->foreignId('approver_id')->constrained('users')->restrictOnDelete();
            $table->string('approval_level', 32);
            $table->string('decision', 32);
            $table->bigInteger('approved_amount_cents')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('decided_at')->useCurrent();
        });

        Schema::create('work_order_evidence', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_order_id')->constrained('work_orders')->cascadeOnDelete();
            $table->foreignId('municipality_id')->constrained('municipalities')->cascadeOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->string('stage', 32)->index();
            $table->string('title');
            $table->string('disk', 32)->default('local');
            $table->string('path');
            $table->string('original_name');
            $table->string('mime_type', 128);
            $table->unsignedBigInteger('size_bytes');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_order_evidence');
        Schema::dropIfExists('work_order_approvals');
        Schema::dropIfExists('work_order_status_history');
        Schema::dropIfExists('work_orders');
    }
};
