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
        // 1. Centralized Media Library
        Schema::create('cma_media', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('file_name');
            $table->string('original_name');
            $table->string('disk')->default('public');
            $table->string('path');
            $table->string('mime_type');
            $table->string('media_type', 32); // 'image', 'gif', 'video'
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->string('alt_text_en')->nullable();
            $table->string('alt_text_am')->nullable();
            $table->string('alt_text_om')->nullable();
            $table->string('poster_image_path')->nullable();
            $table->unsignedInteger('usage_count')->default(0);
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('media_type');
            $table->index('usage_count');
        });

        // 2. Managed Pages
        Schema::create('cma_pages', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('slug')->unique(); // 'home', 'listings', 'agents', 'companies', 'about'
            $table->string('name_en');
            $table->string('name_am')->nullable();
            $table->string('name_om')->nullable();
            $table->string('title_en')->nullable();
            $table->string('title_am')->nullable();
            $table->string('title_om')->nullable();
            $table->text('meta_description_en')->nullable();
            $table->text('meta_description_am')->nullable();
            $table->text('meta_description_om')->nullable();
            $table->string('status', 32)->default('published'); // 'published', 'draft'
            $table->boolean('is_system')->default(true);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index('status');
        });

        // 3. Managed Sections
        Schema::create('cma_sections', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('page_id')->constrained('cma_pages')->cascadeOnDelete();
            $table->string('section_key', 64);
            $table->string('name');
            $table->integer('order_index')->default(0);
            $table->boolean('is_enabled')->default(true);
            $table->jsonb('settings_json')->nullable();
            $table->foreignId('media_id')->nullable()->constrained('cma_media')->nullOnDelete();
            $table->timestamps();

            $table->index(['page_id', 'section_key']);
            $table->index(['page_id', 'order_index']);
        });

        // 4. Centralized Themes & Token Presets
        Schema::create('cma_themes', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('name');
            $table->string('scope', 32)->default('global'); // 'global', 'home', 'page', 'company'
            $table->unsignedBigInteger('scope_id')->nullable();
            $table->string('status', 32)->default('published'); // 'draft', 'pending_approval', 'published', 'archived'
            $table->unsignedInteger('version')->default(1);
            $table->boolean('is_active')->default(false);
            $table->jsonb('tokens_json');
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index(['scope', 'scope_id']);
            $table->index(['scope', 'is_active']);
            $table->index('status');
        });

        // 5. Header & Footer Navigation
        Schema::create('cma_navigations', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('location', 32); // 'header', 'footer_col2', 'footer_col3', 'footer_col4'
            $table->string('label_en');
            $table->string('label_am')->nullable();
            $table->string('label_om')->nullable();
            $table->string('url');
            $table->string('target', 16)->default('_self');
            $table->integer('order_index')->default(0);
            $table->boolean('is_enabled')->default(true);
            $table->string('badge_text')->nullable();
            $table->string('badge_variant')->nullable();
            $table->timestamps();

            $table->index(['location', 'order_index']);
            $table->index('is_enabled');
        });

        // 6. Publishing Submissions & Maker-Checker Audit
        Schema::create('cma_publish_submissions', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('entity_type', 32); // 'theme', 'page', 'section'
            $table->unsignedBigInteger('entity_id');
            $table->string('status', 32)->default('pending_approval'); // 'draft', 'pending_approval', 'approved', 'rejected', 'published'
            $table->foreignId('submitted_by_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('reviewed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('change_summary');
            $table->text('rejection_reason')->nullable();
            $table->jsonb('snapshot_data')->nullable();
            $table->timestamp('submitted_at');
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index(['entity_type', 'entity_id']);
            $table->index('status');
            $table->index('submitted_by_user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cma_publish_submissions');
        Schema::dropIfExists('cma_navigations');
        Schema::dropIfExists('cma_themes');
        Schema::dropIfExists('cma_sections');
        Schema::dropIfExists('cma_pages');
        Schema::dropIfExists('cma_media');
    }
};
