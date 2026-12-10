<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('emergency_alerts', function (Blueprint $table) {
            $table->id();
            $table->string('reference_code', 32)->unique();
            $table->foreignId('municipality_id')->constrained('municipalities')->cascadeOnDelete();
            $table->foreignId('ward_id')->nullable()->constrained('wards')->nullOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('category', 64)->index();
            $table->string('severity', 32)->index();
            $table->string('title');
            $table->text('instructions');
            $table->string('status', 32)->default('active')->index();
            $table->timestamp('published_at')->useCurrent();
            $table->timestamp('expires_at')->nullable()->index();
            $table->foreignId('acknowledged_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('acknowledged_at')->nullable();
            $table->foreignId('withdrawn_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('withdrawn_at')->nullable();
            $table->text('withdrawal_reason')->nullable();
            $table->timestamps();

            $table->index(['municipality_id', 'status']);
        });

        Schema::create('emergency_alert_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('emergency_alert_id')->constrained('emergency_alerts')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('channel', 32);
            $table->string('idempotency_key', 128)->unique();
            $table->timestamp('delivered_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('emergency_alert_deliveries');
        Schema::dropIfExists('emergency_alerts');
    }
};
