<?php

declare(strict_types=1);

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
        Schema::table('companies', function (Blueprint $table) {
            if (! Schema::hasColumn('companies', 'slug')) {
                $table->string('slug')->nullable()->unique()->after('legal_name');
            }
            if (! Schema::hasColumn('companies', 'logo_path')) {
                $table->string('logo_path')->nullable()->after('brand_color');
            }
            if (! Schema::hasColumn('companies', 'cover_image_path')) {
                $table->string('cover_image_path')->nullable()->after('logo_path');
            }
            if (! Schema::hasColumn('companies', 'brand_accent_color')) {
                $table->string('brand_accent_color', 32)->nullable()->default('#FFDC14')->after('cover_image_path');
            }
            if (! Schema::hasColumn('companies', 'description_en')) {
                $table->text('description_en')->nullable()->after('brand_accent_color');
            }
            if (! Schema::hasColumn('companies', 'description_am')) {
                $table->text('description_am')->nullable()->after('description_en');
            }
            if (! Schema::hasColumn('companies', 'description_om')) {
                $table->text('description_om')->nullable()->after('description_am');
            }
            if (! Schema::hasColumn('companies', 'is_verified')) {
                $table->boolean('is_verified')->default(false)->after('status');
            }
            if (! Schema::hasColumn('companies', 'email')) {
                $table->string('email')->nullable()->after('brand_accent_color');
            }
            if (! Schema::hasColumn('companies', 'phone')) {
                $table->string('phone')->nullable()->after('email');
            }
            if (! Schema::hasColumn('companies', 'website')) {
                $table->string('website')->nullable()->after('phone');
            }
            if (! Schema::hasColumn('companies', 'city')) {
                $table->string('city')->nullable()->after('website');
            }
            if (! Schema::hasColumn('companies', 'headquarters_address')) {
                $table->string('headquarters_address')->nullable()->after('city');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn([
                'slug',
                'logo_path',
                'cover_image_path',
                'brand_accent_color',
                'description_en',
                'description_am',
                'description_om',
                'headquarters_address',
            ]);
        });
    }
};
