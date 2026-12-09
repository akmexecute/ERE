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
        Schema::table('cma_footer_settings', function (Blueprint $table): void {
            $table->boolean('show_brand_banner')->default(false)->after('columns_count');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cma_footer_settings', function (Blueprint $table): void {
            $table->dropColumn('show_brand_banner');
        });
    }
};
