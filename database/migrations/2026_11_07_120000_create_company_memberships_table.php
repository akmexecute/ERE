<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Add is_company_role flag to roles table to strictly distinguish global vs company roles
        Schema::table('roles', function (Blueprint $table): void {
            if (! Schema::hasColumn('roles', 'is_company_role')) {
                $table->boolean('is_company_role')->default(false)->index();
            }
        });

        // 2. Create company_memberships table (User to Company relationship with scoped role & branch)
        Schema::create('company_memberships', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('company_branches')->nullOnDelete();

            // Lifecycle status: active, suspended, revoked
            $table->string('status', 24)->default('active')->index();

            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('suspended_at')->nullable();
            $table->timestampTz('revoked_at')->nullable();
            $table->string('suspension_reason', 500)->nullable();
            $table->string('revocation_reason', 500)->nullable();
            $table->timestampsTz();

            // Strict database-level guarantee: exactly one membership record per user per company
            $table->unique(['company_id', 'user_id'], 'uq_company_user_membership');
            $table->index(['company_id', 'status'], 'idx_company_memberships_status');
            $table->index(['user_id', 'status'], 'idx_user_memberships_status');
        });

        // 3. Create company_membership_branches pivot table for multi-branch membership assignments
        Schema::create('company_membership_branches', function (Blueprint $table): void {
            $table->foreignId('membership_id')->constrained('company_memberships')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('company_branches')->cascadeOnDelete();
            $table->timestampTz('assigned_at')->useCurrent();

            $table->primary(['membership_id', 'branch_id'], 'pk_membership_branch');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_membership_branches');
        Schema::dropIfExists('company_memberships');

        Schema::table('roles', function (Blueprint $table): void {
            if (Schema::hasColumn('roles', 'is_company_role')) {
                $table->dropColumn('is_company_role');
            }
        });
    }
};
