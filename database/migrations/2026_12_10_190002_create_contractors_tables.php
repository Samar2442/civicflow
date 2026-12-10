<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contractors', function (Blueprint $table) {
            $table->id();
            $table->string('reference_code', 32)->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('municipality_id')->constrained('municipalities')->cascadeOnDelete();
            $table->string('business_name');
            $table->string('contact_person');
            $table->string('email');
            $table->string('phone', 30);
            $table->string('address')->nullable();
            $table->string('registration_number', 64)->unique();
            $table->json('service_categories')->nullable();
            $table->date('contract_start_date')->nullable();
            $table->date('contract_expiry_date')->nullable();
            $table->string('contract_status', 32)->default('active')->index();
            $table->string('verification_status', 32)->default('pending_verification')->index();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('verification_notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['municipality_id', 'verification_status']);
        });

        Schema::create('contractor_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contractor_id')->constrained('contractors')->cascadeOnDelete();
            $table->foreignId('municipality_id')->constrained('municipalities')->cascadeOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->string('document_type', 48);
            $table->string('title');
            $table->string('disk', 32)->default('local');
            $table->string('path');
            $table->string('original_name');
            $table->string('mime_type', 128);
            $table->unsignedBigInteger('size_bytes');
            $table->timestamps();
        });

        Schema::create('contractor_performance', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contractor_id')->unique()->constrained('contractors')->cascadeOnDelete();
            $table->foreignId('municipality_id')->constrained('municipalities')->cascadeOnDelete();
            $table->unsignedInteger('completed_work_orders_count')->default(0);
            $table->decimal('on_time_score', 5, 2)->default(100);
            $table->decimal('quality_score', 5, 2)->default(100);
            $table->decimal('rework_score', 5, 2)->default(100);
            $table->decimal('evidence_score', 5, 2)->default(100);
            $table->decimal('recurrence_score', 5, 2)->default(100);
            $table->decimal('inspection_score', 5, 2)->default(100);
            $table->decimal('overall_score', 5, 2)->default(100);
            $table->timestamp('calculated_at')->useCurrent();
            $table->timestamps();
        });

        Schema::create('contractor_performance_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contractor_id')->constrained('contractors')->cascadeOnDelete();
            $table->unsignedBigInteger('work_order_id')->nullable()->index();
            $table->decimal('overall_score', 5, 2);
            $table->json('factor_breakdown');
            $table->text('notes')->nullable();
            $table->timestamp('recorded_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contractor_performance_history');
        Schema::dropIfExists('contractor_performance');
        Schema::dropIfExists('contractor_documents');
        Schema::dropIfExists('contractors');
    }
};
