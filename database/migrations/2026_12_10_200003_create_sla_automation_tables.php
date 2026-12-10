<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sla_policies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('municipality_id')->nullable()->constrained('municipalities')->cascadeOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->foreignId('incident_category_id')->nullable()->constrained('incident_categories')->nullOnDelete();
            $table->string('priority_level', 32)->index();
            $table->unsignedInteger('response_minutes');
            $table->unsignedInteger('resolution_minutes');
            $table->boolean('working_hours_only')->default(false);
            $table->unsignedTinyInteger('work_start_hour')->default(9);
            $table->unsignedTinyInteger('work_end_hour')->default(17);
            $table->string('timezone', 64)->default('UTC');
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('municipal_holidays', function (Blueprint $table) {
            $table->id();
            $table->foreignId('municipality_id')->constrained('municipalities')->cascadeOnDelete();
            $table->date('holiday_date');
            $table->string('name');
            $table->timestamps();

            $table->unique(['municipality_id', 'holiday_date']);
        });

        Schema::create('sla_trackings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('incident_id')->unique()->constrained('incidents')->cascadeOnDelete();
            $table->foreignId('municipality_id')->constrained('municipalities')->cascadeOnDelete();
            $table->foreignId('sla_policy_id')->constrained('sla_policies')->restrictOnDelete();
            $table->timestamp('started_at');
            $table->timestamp('response_due_at')->index();
            $table->timestamp('resolution_due_at')->index();
            $table->timestamp('first_responded_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->boolean('is_paused')->default(false);
            $table->timestamp('paused_at')->nullable();
            $table->unsignedInteger('total_paused_minutes')->default(0);
            $table->unsignedTinyInteger('current_escalation_level')->default(0);
            $table->string('status', 32)->default('on_track')->index();
            $table->timestamp('approaching_notified_at')->nullable();
            $table->timestamp('breached_notified_at')->nullable();
            $table->timestamps();

            $table->index(['municipality_id', 'status']);
        });

        Schema::create('sla_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sla_tracking_id')->constrained('sla_trackings')->cascadeOnDelete();
            $table->foreignId('incident_id')->constrained('incidents')->cascadeOnDelete();
            $table->foreignId('municipality_id')->constrained('municipalities')->cascadeOnDelete();
            $table->string('event_type', 48)->index();
            $table->unsignedTinyInteger('escalation_level')->default(0);
            $table->text('details')->nullable();
            $table->string('idempotency_key', 128)->unique();
            $table->timestamp('occurred_at')->useCurrent()->index();
        });

        Schema::create('sla_escalations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sla_tracking_id')->constrained('sla_trackings')->cascadeOnDelete();
            $table->foreignId('incident_id')->constrained('incidents')->cascadeOnDelete();
            $table->foreignId('municipality_id')->constrained('municipalities')->cascadeOnDelete();
            $table->unsignedTinyInteger('previous_level');
            $table->unsignedTinyInteger('new_level');
            $table->foreignId('notified_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('reason');
            $table->timestamp('escalated_at')->useCurrent();
        });

        Schema::create('sla_exceptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sla_tracking_id')->constrained('sla_trackings')->cascadeOnDelete();
            $table->foreignId('incident_id')->constrained('incidents')->cascadeOnDelete();
            $table->foreignId('municipality_id')->constrained('municipalities')->cascadeOnDelete();
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('reason');
            $table->string('status', 32)->default('pending');
            $table->timestamp('paused_from')->nullable();
            $table->timestamp('paused_until')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sla_exceptions');
        Schema::dropIfExists('sla_escalations');
        Schema::dropIfExists('sla_events');
        Schema::dropIfExists('sla_trackings');
        Schema::dropIfExists('municipal_holidays');
        Schema::dropIfExists('sla_policies');
    }
};
