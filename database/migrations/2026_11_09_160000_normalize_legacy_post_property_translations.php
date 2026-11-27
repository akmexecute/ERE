<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Safely normalize exact legacy defective "+ Post Property" translation strings
     * in the system_translations catalog without modifying any administrator customizations
     * or unrelated translation keys.
     */
    public function up(): void
    {
        if (! Schema::hasTable('system_translations')) {
            return;
        }

        $legacyFixes = [
            'en' => ['old' => '+ Post Property', 'new' => 'Post Property'],
            'am' => ['old' => '+ ንብረት ይለጥፉ', 'new' => 'ንብረት ይለጥፉ'],
            'om' => ['old' => '+ Qabeenya Maxxansaa', 'new' => 'Qabeenya Maxxansaa'],
        ];

        foreach ($legacyFixes as $locale => $fix) {
            DB::table('system_translations')
                ->where('group', 'app')
                ->where('key', 'nav.post_property')
                ->where('locale', $locale)
                ->where('value', $fix['old'])
                ->update([
                    'value' => $fix['new'],
                    'updated_at' => now(),
                ]);

            Cache::forget("system_translations:{$locale}:app");
        }
    }

    public function down(): void
    {
        // Reverting to defective prefixed strings is not desired.
    }
};
