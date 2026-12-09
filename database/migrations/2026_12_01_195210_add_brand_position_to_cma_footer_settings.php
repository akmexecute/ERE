<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('cma_footer_settings', function (Blueprint $table): void {
            $table->string('brand_position', 16)->default('none')->after('show_brand_banner');
        });

        DB::table('cma_footer_settings')
            ->where('show_brand_banner', true)
            ->update(['brand_position' => 'top']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cma_footer_settings', function (Blueprint $table): void {
            $table->dropColumn('brand_position');
        });
    }
};
