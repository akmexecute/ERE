<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('host_payouts', function (Blueprint $table): void {
            if (! Schema::hasColumn('host_payouts', 'approval_policy')) {
                $table->string('approval_policy', 32)->default('two_person_approval')->after('status')->index();
            }
            if (! Schema::hasColumn('host_payouts', 'approval_policy_version')) {
                $table->unsignedInteger('approval_policy_version')->nullable()->after('approval_policy');
            }
            if (! Schema::hasColumn('host_payouts', 'approval_policy_snapshot_at')) {
                $table->timestampTz('approval_policy_snapshot_at')->nullable()->after('approval_policy_version');
            }
        });

        // Safe backward-compatible backfill: ensure all existing payouts preserve two-person approval
        DB::table('host_payouts')
            ->whereNull('approval_policy')
            ->orWhere('approval_policy', '')
            ->update([
                'approval_policy' => 'two_person_approval',
                'approval_policy_version' => 1,
                'approval_policy_snapshot_at' => now(),
            ]);
    }

    public function down(): void
    {
        Schema::table('host_payouts', function (Blueprint $table): void {
            $columns = [
                'approval_policy',
                'approval_policy_version',
                'approval_policy_snapshot_at',
            ];

            foreach ($columns as $column) {
                if (Schema::hasColumn('host_payouts', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
