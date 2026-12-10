<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('municipality_id')->nullable()->after('id')->constrained('municipalities')->nullOnDelete();
            $table->foreignId('department_id')->nullable()->after('municipality_id')->constrained('departments')->nullOnDelete();
            $table->string('phone', 30)->nullable()->after('email');
            $table->text('mfa_secret')->nullable()->after('password');
            $table->boolean('mfa_enabled')->default(false)->after('mfa_secret');
            $table->timestamp('mfa_confirmed_at')->nullable()->after('mfa_enabled');
            $table->text('mfa_recovery_codes')->nullable()->after('mfa_confirmed_at');
            $table->boolean('is_active')->default(true)->index()->after('mfa_recovery_codes');
            $table->timestamp('last_login_at')->nullable()->after('is_active');
            $table->softDeletes();
        });

        Schema::table('departments', function (Blueprint $table) {
            $table->foreign('head_user_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            $table->dropForeign(['head_user_id']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['municipality_id']);
            $table->dropForeign(['department_id']);
            $table->dropColumn([
                'municipality_id',
                'department_id',
                'phone',
                'mfa_secret',
                'mfa_enabled',
                'mfa_confirmed_at',
                'mfa_recovery_codes',
                'is_active',
                'last_login_at',
                'deleted_at',
            ]);
        });
    }
};
