<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('budget_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug', 64)->unique();
            $table->string('code', 16)->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('budgets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('municipality_id')->constrained('municipalities')->cascadeOnDelete();
            $table->foreignId('department_id')->constrained('departments')->restrictOnDelete();
            $table->foreignId('category_id')->constrained('budget_categories')->restrictOnDelete();
            $table->unsignedSmallInteger('fiscal_year');
            $table->string('title');
            $table->bigInteger('approved_amount_cents')->default(0);
            $table->bigInteger('allocated_amount_cents')->default(0);
            $table->bigInteger('reserved_amount_cents')->default(0);
            $table->bigInteger('committed_amount_cents')->default(0);
            $table->bigInteger('spent_amount_cents')->default(0);
            $table->string('status', 32)->default('draft')->index();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['municipality_id', 'department_id', 'category_id', 'fiscal_year'], 'budget_unique_scope');
        });

        Schema::create('budget_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_ref', 40)->unique();
            $table->foreignId('municipality_id')->constrained('municipalities')->cascadeOnDelete();
            $table->foreignId('budget_id')->constrained('budgets')->cascadeOnDelete();
            $table->foreignId('work_order_id')->nullable()->constrained('work_orders')->nullOnDelete();
            $table->string('type', 32)->index();
            $table->bigInteger('amount_cents');
            $table->bigInteger('balance_after_cents');
            $table->string('idempotency_key', 100)->nullable()->unique();
            $table->string('description');
            $table->foreignId('acted_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('recorded_at')->useCurrent()->index();
        });

        Schema::create('expenditures', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_ref', 40)->unique();
            $table->foreignId('municipality_id')->constrained('municipalities')->cascadeOnDelete();
            $table->foreignId('department_id')->constrained('departments')->restrictOnDelete();
            $table->foreignId('budget_id')->constrained('budgets')->restrictOnDelete();
            $table->foreignId('work_order_id')->nullable()->constrained('work_orders')->nullOnDelete();
            $table->foreignId('contractor_id')->nullable()->constrained('contractors')->nullOnDelete();
            $table->string('expense_category', 64);
            $table->text('description');
            $table->bigInteger('amount_cents');
            $table->date('transaction_date')->index();
            $table->string('invoice_reference', 64)->nullable();
            $table->string('payment_status', 32)->default('draft')->index();
            $table->foreignId('submitted_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->boolean('is_public_summary')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['municipality_id', 'payment_status']);
        });

        Schema::create('financial_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('municipality_id')->constrained('municipalities')->cascadeOnDelete();
            $table->morphs('approvable');
            $table->foreignId('approver_id')->constrained('users')->restrictOnDelete();
            $table->string('decision', 32);
            $table->text('notes')->nullable();
            $table->timestamp('decided_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_approvals');
        Schema::dropIfExists('expenditures');
        Schema::dropIfExists('budget_transactions');
        Schema::dropIfExists('budgets');
        Schema::dropIfExists('budget_categories');
    }
};
