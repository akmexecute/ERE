<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('cma_navigations')) {
            return;
        }

        $hasHeader = DB::table('cma_navigations')->where('location', 'header')->exists();
        $hasAbout = DB::table('cma_navigations')
            ->where('location', 'header')
            ->where('url', '/about')
            ->exists();

        if ($hasHeader && ! $hasAbout) {
            $maxOrder = (int) DB::table('cma_navigations')->where('location', 'header')->max('order_index');

            DB::table('cma_navigations')->insert([
                'uuid' => (string) Str::uuid(),
                'location' => 'header',
                'label_en' => 'About Us',
                'label_am' => 'ስለ እኛ',
                'label_om' => "Waa'ee Keenya",
                'url' => '/about',
                'target' => '_self',
                'order_index' => $maxOrder + 1,
                'is_enabled' => true,
                'badge_text' => null,
                'badge_variant' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('cma_navigations')) {
            return;
        }

        DB::table('cma_navigations')
            ->where('location', 'header')
            ->where('url', '/about')
            ->delete();
    }
};
