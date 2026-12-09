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
        Schema::table('verifications', function (Blueprint $table): void {
            if (! Schema::hasColumn('verifications', 'submitted_payload_json')) {
                $table->json('submitted_payload_json')->nullable()->after('authority_scope');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('verifications', function (Blueprint $table): void {
            if (Schema::hasColumn('verifications', 'submitted_payload_json')) {
                $table->dropColumn('submitted_payload_json');
            }
        });
    }
};
