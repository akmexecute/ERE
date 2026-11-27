<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('host_payouts', function (Blueprint $table): void {
            if (! Schema::hasColumn('host_payouts', 'initiated_by_user_id')) {
                $table->foreignId('initiated_by_user_id')->nullable()->after('status')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('host_payouts', 'initiated_at')) {
                $table->timestampTz('initiated_at')->nullable()->after('initiated_by_user_id');
            }
            if (! Schema::hasColumn('host_payouts', 'submission_note')) {
                $table->string('submission_note', 500)->nullable()->after('initiated_at');
            }
            if (! Schema::hasColumn('host_payouts', 'rejection_reason')) {
                $table->string('rejection_reason', 500)->nullable()->after('approved_at');
            }
            if (! Schema::hasColumn('host_payouts', 'rejected_by_user_id')) {
                $table->foreignId('rejected_by_user_id')->nullable()->after('rejection_reason')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('host_payouts', 'rejected_at')) {
                $table->timestampTz('rejected_at')->nullable()->after('rejected_by_user_id');
            }
            if (! Schema::hasColumn('host_payouts', 'release_reason')) {
                $table->string('release_reason', 500)->nullable()->after('held_by_user_id');
            }
            if (! Schema::hasColumn('host_payouts', 'released_by_user_id')) {
                $table->foreignId('released_by_user_id')->nullable()->after('release_reason')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('host_payouts', 'released_at')) {
                $table->timestampTz('released_at')->nullable()->after('released_by_user_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('host_payouts', function (Blueprint $table): void {
            $columns = [
                'initiated_by_user_id',
                'initiated_at',
                'submission_note',
                'rejection_reason',
                'rejected_by_user_id',
                'rejected_at',
                'release_reason',
                'released_by_user_id',
                'released_at',
            ];

            foreach ($columns as $column) {
                if (Schema::hasColumn('host_payouts', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
