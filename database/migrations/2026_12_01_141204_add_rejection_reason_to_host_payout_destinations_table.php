<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('host_payout_destinations') && ! Schema::hasColumn('host_payout_destinations', 'rejection_reason')) {
            Schema::table('host_payout_destinations', function (Blueprint $table): void {
                $table->string('rejection_reason', 500)->nullable()->after('status');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('host_payout_destinations') && Schema::hasColumn('host_payout_destinations', 'rejection_reason')) {
            Schema::table('host_payout_destinations', function (Blueprint $table): void {
                $table->dropColumn('rejection_reason');
            });
        }
    }
};
