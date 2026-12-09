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
        Schema::create('platform_languages', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 16)->unique();
            $table->string('name', 80);
            $table->string('native_name', 80);
            $table->string('short_code', 12);
            $table->string('flag', 16)->default('🌐');
            $table->string('direction', 3)->default('ltr');
            $table->boolean('is_default')->default(false);
            $table->boolean('is_enabled')->default(true)->index();
            $table->boolean('is_system')->default(false);
            $table->unsignedInteger('sort_order')->default(100);
            $table->timestampsTz();
        });

        $now = now();
        DB::table('platform_languages')->insert([
            [
                'code' => 'en',
                'name' => 'English',
                'native_name' => 'English',
                'short_code' => 'EN',
                'flag' => '🇬🇧',
                'direction' => 'ltr',
                'is_default' => true,
                'is_enabled' => true,
                'is_system' => true,
                'sort_order' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'am',
                'name' => 'Amharic',
                'native_name' => 'አማርኛ',
                'short_code' => 'አማ',
                'flag' => '🇪🇹',
                'direction' => 'ltr',
                'is_default' => false,
                'is_enabled' => true,
                'is_system' => true,
                'sort_order' => 2,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'om',
                'name' => 'Afaan Oromo',
                'native_name' => 'Afaan Oromoo',
                'short_code' => 'OM',
                'flag' => '🌳',
                'direction' => 'ltr',
                'is_default' => false,
                'is_enabled' => true,
                'is_system' => true,
                'sort_order' => 3,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_languages');
    }
};
