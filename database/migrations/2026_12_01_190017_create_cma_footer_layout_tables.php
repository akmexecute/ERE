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
        Schema::create('cma_footer_settings', function (Blueprint $table): void {
            $table->id();
            $table->unsignedTinyInteger('rows_count')->default(1);
            $table->unsignedTinyInteger('columns_count')->default(4);
            $table->timestamps();
        });

        Schema::create('cma_footer_columns', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('location', 32)->unique();
            $table->unsignedTinyInteger('row_index');
            $table->unsignedTinyInteger('column_index');
            $table->string('title_en', 80);
            $table->string('title_am', 80)->nullable();
            $table->string('title_om', 80)->nullable();
            $table->boolean('show_brand_intro')->default(false);
            $table->timestamps();

            $table->index(['row_index', 'column_index']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cma_footer_columns');
        Schema::dropIfExists('cma_footer_settings');
    }
};
