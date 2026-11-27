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
        if (! Schema::hasTable('ai_provider_configurations')) {
            Schema::create('ai_provider_configurations', function (Blueprint $table): void {
                $table->id();
                $table->string('provider_id', 32)->unique();
                $table->string('provider_name', 64);
                $table->text('api_key_encrypted')->nullable();
                $table->string('selected_model', 100);
                $table->json('available_models')->nullable();
                $table->string('connection_status', 32)->default('not_configured');
                $table->text('last_error_message')->nullable();
                $table->timestamp('last_tested_at')->nullable();
                $table->timestamp('last_connected_at')->nullable();
                $table->timestamp('credential_updated_at')->nullable();
                $table->json('metadata')->nullable();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index('connection_status');
            });
        }

        if (! Schema::hasTable('ai_usage_logs')) {
            Schema::create('ai_usage_logs', function (Blueprint $table): void {
                $table->id();
                $table->string('provider_id', 32)->index();
                $table->string('model', 100);
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('listing_id')->nullable()->constrained('listings')->nullOnDelete();
                $table->string('feature', 64)->default('listing_copy')->index();
                $table->unsignedInteger('prompt_tokens')->nullable();
                $table->unsignedInteger('completion_tokens')->nullable();
                $table->unsignedInteger('total_tokens')->nullable();
                $table->unsignedInteger('duration_ms')->nullable();
                $table->string('status', 32)->index(); // success, failed, fallback
                $table->string('error_type', 64)->nullable();
                $table->timestamp('created_at')->useCurrent()->index();

                $table->index(['user_id', 'created_at']);
            });
        }

        // Seed initial provider configuration records
        $defaultProviders = [
            [
                'provider_id' => 'gemini',
                'provider_name' => 'Google Gemini API',
                'selected_model' => 'gemini-2.0-flash',
                'available_models' => json_encode([
                    ['id' => 'gemini-2.0-flash', 'name' => 'Gemini 2.0 Flash (Recommended)', 'context_window' => '1M tokens'],
                    ['id' => 'gemini-1.5-flash', 'name' => 'Gemini 1.5 Flash (Fast & Efficient)', 'context_window' => '1M tokens'],
                    ['id' => 'gemini-1.5-pro', 'name' => 'Gemini 1.5 Pro (High Reasoning)', 'context_window' => '2M tokens'],
                ]),
                'connection_status' => 'not_configured',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'provider_id' => 'groq',
                'provider_name' => 'Groq API',
                'selected_model' => 'llama-3.3-70b-versatile',
                'available_models' => json_encode([
                    ['id' => 'llama-3.3-70b-versatile', 'name' => 'Llama 3.3 70B Versatile (Ultra Fast)', 'context_window' => '128k tokens'],
                    ['id' => 'llama-3.1-8b-instant', 'name' => 'Llama 3.1 8B Instant (Extremely Fast)', 'context_window' => '128k tokens'],
                    ['id' => 'mixtral-8x7b-32768', 'name' => 'Mixtral 8x7B (Balanced Performance)', 'context_window' => '32k tokens'],
                ]),
                'connection_status' => 'not_configured',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'provider_id' => 'openrouter',
                'provider_name' => 'OpenRouter API',
                'selected_model' => 'meta-llama/llama-3.3-70b-instruct',
                'available_models' => json_encode([
                    ['id' => 'meta-llama/llama-3.3-70b-instruct', 'name' => 'Llama 3.3 70B Instruct', 'context_window' => '128k tokens'],
                    ['id' => 'anthropic/claude-3.5-sonnet', 'name' => 'Claude 3.5 Sonnet (Premium)', 'context_window' => '200k tokens'],
                    ['id' => 'openai/gpt-4o', 'name' => 'GPT-4o (Multimodal Leader)', 'context_window' => '128k tokens'],
                    ['id' => 'google/gemini-2.0-flash-001', 'name' => 'Gemini 2.0 Flash via OpenRouter', 'context_window' => '1M tokens'],
                ]),
                'connection_status' => 'not_configured',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        foreach ($defaultProviders as $provider) {
            DB::table('ai_provider_configurations')->updateOrInsert(
                ['provider_id' => $provider['provider_id']],
                $provider
            );
        }

        // Seed RBAC permissions
        $permissions = [
            ['slug' => 'ai_providers.view', 'module' => 'ai_management'],
            ['slug' => 'ai_providers.manage', 'module' => 'ai_management'],
            ['slug' => 'ai_providers.test_connection', 'module' => 'ai_management'],
            ['slug' => 'ai_providers.toggle', 'module' => 'ai_management'],
            ['slug' => 'ai_providers.delete_credentials', 'module' => 'ai_management'],
        ];

        foreach ($permissions as $p) {
            DB::table('permissions')->updateOrInsert(
                ['slug' => $p['slug']],
                array_merge($p, ['created_at' => now(), 'updated_at' => now()])
            );
        }

        // Grant all permissions to super_admin and platform_admin
        $roleSlugs = ['super_admin', 'platform_admin'];
        foreach ($roleSlugs as $roleSlug) {
            $roleId = DB::table('roles')->where('slug', $roleSlug)->value('id');
            if ($roleId) {
                foreach ($permissions as $p) {
                    $permissionId = DB::table('permissions')->where('slug', $p['slug'])->value('id');
                    if ($permissionId) {
                        DB::table('role_permissions')->updateOrInsert([
                            'role_id' => $roleId,
                            'permission_id' => $permissionId,
                        ]);
                    }
                }
            }
        }

        // Register default global settings in system_settings if table exists
        if (Schema::hasTable('system_settings')) {
            DB::table('system_settings')->updateOrInsert(
                ['key' => 'ai_enabled'],
                [
                    'group' => 'ai',
                    'key' => 'ai_enabled',
                    'value_json' => json_encode(['value' => false]),
                    'type' => 'bool',
                    'is_public' => false,
                    'description' => 'Global toggle enabling or disabling live AI provider generation across the platform.',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );

            DB::table('system_settings')->updateOrInsert(
                ['key' => 'ai_active_provider'],
                [
                    'group' => 'ai',
                    'key' => 'ai_active_provider',
                    'value_json' => json_encode(['value' => 'gemini']),
                    'type' => 'string',
                    'is_public' => false,
                    'description' => 'The currently active AI provider ID (e.g. gemini, groq, openrouter).',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_usage_logs');
        Schema::dropIfExists('ai_provider_configurations');

        DB::table('permissions')->whereIn('slug', [
            'ai_providers.view',
            'ai_providers.manage',
            'ai_providers.test_connection',
            'ai_providers.toggle',
            'ai_providers.delete_credentials',
        ])->delete();

        if (Schema::hasTable('system_settings')) {
            DB::table('system_settings')->whereIn('key', ['ai_enabled', 'ai_active_provider'])->delete();
        }
    }
};
