<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table): void {
            if (! Schema::hasColumn('properties', 'branch_id')) {
                $table->foreignId('branch_id')
                    ->nullable()
                    ->after('company_id')
                    ->constrained('company_branches')
                    ->nullOnDelete();

                $table->index(['company_id', 'branch_id'], 'idx_properties_company_branch');
            }
        });
    }

    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table): void {
            if (Schema::hasColumn('properties', 'branch_id')) {
                $table->dropIndex('idx_properties_company_branch');
                $table->dropConstrainedForeignId('branch_id');
            }
        });
    }
};
