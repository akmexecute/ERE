<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\AI\Models\AiProviderConfiguration;
use App\Domains\AI\Providers\GeminiProvider;
use App\Domains\AI\Providers\GroqProvider;
use App\Domains\AI\Providers\OpenRouterProvider;
use App\Domains\AI\Services\AiListingCopyService;
use App\Domains\AI\Services\AiProviderManager;
use App\Domains\User\Models\User;
use Database\Seeders\RbacRolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

final class AiProviderManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    private User $platformAdmin;

    private User $regularBuyer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacRolePermissionSeeder::class);

        $this->superAdmin = $this->createTestUser('Super Admin', 'super@example.com', 'super_admin');
        $this->platformAdmin = $this->createTestUser('Platform Admin', 'platform@example.com', 'platform_admin');
        $this->regularBuyer = $this->createTestUser('Regular Buyer', 'buyer@example.com', 'buyer');

        // Ensure provider configuration rows exist
        foreach (['gemini', 'groq', 'openrouter'] as $pId) {
            AiProviderConfiguration::firstOrCreate(
                ['provider_id' => $pId],
                [
                    'provider_name' => ucfirst($pId),
                    'selected_model' => match ($pId) {
                        'gemini' => 'gemini-2.0-flash',
                        'groq' => 'llama-3.3-70b-versatile',
                        'openrouter' => 'meta-llama/llama-3.3-70b-instruct',
                    },
                    'available_models' => [],
                    'connection_status' => 'not_configured',
                ]
            );
        }
    }

    private function createTestUser(string $name, string $email, string $roleSlug): User
    {
        /** @var User $user */
        $user = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => $name,
            'email' => $email,
            'phone' => '+251911'.str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT),
            'status' => 'active',
            'verification_level' => 3,
            'phone_verified_at' => now(),
            'identity_verified_at' => now(),
        ]);

        $user->assignRole($roleSlug);

        return $user;
    }

    public function test_unauthenticated_user_cannot_access_ai_providers_settings(): void
    {
        $response = $this->get('/admin/settings/ai-providers');
        $response->assertRedirect('/login');
    }

    public function test_unauthorized_user_without_permission_cannot_access_ai_providers_settings(): void
    {
        $response = $this->actingAs($this->regularBuyer)->get('/admin/settings/ai-providers');
        $response->assertStatus(403);
    }

    public function test_super_admin_can_access_ai_providers_settings(): void
    {
        $response = $this->actingAs($this->superAdmin)->get('/admin/settings/ai-providers');

        $response->assertStatus(200);
        $response->assertViewIs('admin.settings.ai-providers');
        $response->assertSee('AI Provider &amp; Model Management', false);
        $response->assertSee('Google Gemini API');
        $response->assertSee('Groq Fast Inference');
        $response->assertSee('OpenRouter Multi-Model Gateway');
    }

    public function test_platform_admin_with_view_permission_can_access_settings(): void
    {
        $response = $this->actingAs($this->platformAdmin)->get('/admin/settings/ai-providers');
        $response->assertStatus(200);
    }

    public function test_admin_can_save_api_key_and_model_and_key_is_encrypted_at_rest(): void
    {
        $secretKey = 'AIzaSyTestGeminiKeySample987654321';

        $response = $this->actingAs($this->superAdmin)->postJson(
            route('admin.settings.ai_providers.update', 'gemini'),
            [
                'api_key' => $secretKey,
                'selected_model' => 'gemini-2.0-flash',
            ]
        );

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'provider' => [
                'provider_id' => 'gemini',
                'has_api_key' => true,
                'masked_api_key' => '••••••••••••••••••••',
                'selected_model' => 'gemini-2.0-flash',
            ],
        ]);

        // Verify secret key is NEVER returned in response JSON
        $this->assertStringNotContainsString($secretKey, $response->getContent());

        // Verify stored in DB encrypted and NOT in plaintext
        $rawRow = DB::table('ai_provider_configurations')->where('provider_id', 'gemini')->first();
        $this->assertNotNull($rawRow->api_key_encrypted);
        $this->assertNotEquals($secretKey, $rawRow->api_key_encrypted);
        $this->assertSame($secretKey, Crypt::decryptString($rawRow->api_key_encrypted));
    }

    public function test_blank_api_key_preserves_existing_encrypted_credential(): void
    {
        $initialKey = 'InitialSecretKeyToKeep123';

        // Save initial key
        $this->actingAs($this->superAdmin)->postJson(
            route('admin.settings.ai_providers.update', 'groq'),
            [
                'api_key' => $initialKey,
                'selected_model' => 'llama-3.3-70b-versatile',
            ]
        )->assertStatus(200);

        // Update with empty/blank api_key but new model
        $response = $this->actingAs($this->superAdmin)->postJson(
            route('admin.settings.ai_providers.update', 'groq'),
            [
                'api_key' => '',
                'selected_model' => 'llama-3.1-8b-instant',
            ]
        );

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'provider' => [
                'provider_id' => 'groq',
                'has_api_key' => true,
                'selected_model' => 'llama-3.1-8b-instant',
            ],
        ]);

        $rawRow = DB::table('ai_provider_configurations')->where('provider_id', 'groq')->first();
        $this->assertSame($initialKey, Crypt::decryptString($rawRow->api_key_encrypted));
    }

    public function test_admin_can_switch_active_provider_when_configured(): void
    {
        // Configure Gemini and Groq
        $this->actingAs($this->superAdmin)->postJson(
            route('admin.settings.ai_providers.update', 'gemini'),
            ['api_key' => 'gemini-key', 'selected_model' => 'gemini-2.0-flash']
        );
        $this->actingAs($this->superAdmin)->postJson(
            route('admin.settings.ai_providers.update', 'groq'),
            ['api_key' => 'groq-key', 'selected_model' => 'llama-3.3-70b-versatile']
        );

        // Switch to Groq
        $response = $this->actingAs($this->superAdmin)->postJson(
            route('admin.settings.ai_providers.switch'),
            ['provider_id' => 'groq']
        );

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'active_provider_id' => 'groq',
        ]);

        $manager = app(AiProviderManager::class);
        $this->assertSame('groq', $manager->getActiveProviderId());
    }

    public function test_admin_cannot_switch_to_unconfigured_provider(): void
    {
        // OpenRouter has no key
        $response = $this->actingAs($this->superAdmin)->postJson(
            route('admin.settings.ai_providers.switch'),
            ['provider_id' => 'openrouter']
        );

        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
        ]);
        $this->assertStringContainsString('no saved API key', $response->json('message'));
    }

    public function test_admin_can_toggle_global_ai_feature(): void
    {
        // Turn ON
        $responseOn = $this->actingAs($this->superAdmin)->postJson(
            route('admin.settings.ai_providers.toggle'),
            ['enabled' => true]
        );
        $responseOn->assertStatus(200);
        $responseOn->assertJson(['success' => true, 'ai_enabled' => true]);

        $manager = app(AiProviderManager::class);
        $this->assertTrue($manager->isAiEnabled());

        // Turn OFF
        $responseOff = $this->actingAs($this->superAdmin)->postJson(
            route('admin.settings.ai_providers.toggle'),
            ['enabled' => false]
        );
        $responseOff->assertStatus(200);
        $responseOff->assertJson(['success' => true, 'ai_enabled' => false]);
        $this->assertFalse($manager->isAiEnabled());
    }

    public function test_test_connection_endpoint_with_mocked_http_success(): void
    {
        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                ['text' => 'PONG'],
                            ],
                        ],
                    ],
                ],
                'usageMetadata' => [
                    'promptTokenCount' => 2,
                    'candidatesTokenCount' => 2,
                    'totalTokenCount' => 4,
                ],
            ], 200),
        ]);

        $response = $this->actingAs($this->superAdmin)->postJson(
            route('admin.settings.ai_providers.test', 'gemini'),
            [
                'api_key' => 'AIzaSyMockValidKey123',
                'model' => 'gemini-2.0-flash',
            ]
        );

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'status' => 'connected',
            'model' => 'gemini-2.0-flash',
        ]);
    }

    public function test_test_connection_endpoint_with_mocked_http_auth_failure(): void
    {
        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'error' => [
                    'code' => 401,
                    'message' => 'API_KEY_INVALID: API key not valid. Please pass a valid API key.',
                    'status' => 'UNAUTHENTICATED',
                ],
            ], 401),
        ]);

        $response = $this->actingAs($this->superAdmin)->postJson(
            route('admin.settings.ai_providers.test', 'gemini'),
            [
                'api_key' => 'AIzaSyBadKey',
                'model' => 'gemini-2.0-flash',
            ]
        );

        $response->assertStatus(200);
        $response->assertJson([
            'success' => false,
            'status' => 'auth_failed',
        ]);
        $this->assertStringContainsString('Authentication failed', $response->json('message'));
    }

    public function test_admin_can_delete_credentials(): void
    {
        // First set key
        $this->actingAs($this->superAdmin)->postJson(
            route('admin.settings.ai_providers.update', 'groq'),
            ['api_key' => 'groq-key-to-delete', 'selected_model' => 'llama-3.3-70b-versatile']
        );

        $response = $this->actingAs($this->superAdmin)->deleteJson(
            route('admin.settings.ai_providers.delete', 'groq')
        );

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'provider_id' => 'groq',
        ]);

        $rawRow = DB::table('ai_provider_configurations')->where('provider_id', 'groq')->first();
        $this->assertNull($rawRow->api_key_encrypted);
    }

    public function test_ai_listing_copy_service_uses_active_provider_when_ai_enabled(): void
    {
        $manager = app(AiProviderManager::class);
        $manager->setAiEnabled(true, $this->superAdmin->id);

        // Configure Groq
        $manager->saveConfiguration('groq', [
            'api_key' => 'gsk_valid_mock_key',
            'selected_model' => 'llama-3.3-70b-versatile',
        ], $this->superAdmin->id);
        $manager->setActiveProviderId('groq', $this->superAdmin->id);

        Http::fake([
            'https://api.groq.com/openai/v1/chat/completions' => Http::response([
                'choices' => [
                    [
                        'message' => [
                            'content' => 'Presenting an executive 4-bedroom villa for sale situated in Bole, Addis Ababa. Spanning 280 m² in excellent condition with standby generator and solar backup.',
                        ],
                    ],
                ],
                'usage' => [
                    'prompt_tokens' => 120,
                    'completion_tokens' => 45,
                    'total_tokens' => 165,
                ],
            ], 200),
        ]);

        $service = app(AiListingCopyService::class);
        $result = $service->generateDetailed([
            'property_type' => 'Villa',
            'transaction_mode' => 'sale',
            'city' => 'Addis Ababa',
            'subcity' => 'Bole',
            'bedrooms' => 4,
            'bathrooms' => 3,
            'area_sqm' => 280,
            'price_etb' => 24000000,
            'has_generator' => true,
            'has_solar' => true,
        ], 'en', $this->superAdmin->id);

        $this->assertSame('ai_provider', $result['engine']);
        $this->assertSame('groq', $result['provider']);
        $this->assertFalse($result['is_fallback']);
        $this->assertStringContainsString('executive 4-bedroom villa', $result['description']);
        $this->assertSame(165, $result['total_tokens']);

        // Verify telemetry recorded
        $this->assertDatabaseHas('ai_usage_logs', [
            'provider_id' => 'groq',
            'status' => 'success',
            'total_tokens' => 165,
        ]);
    }

    public function test_ai_listing_copy_service_falls_back_to_template_when_provider_fails(): void
    {
        $manager = app(AiProviderManager::class);
        $manager->setAiEnabled(true, $this->superAdmin->id);

        $manager->saveConfiguration('gemini', [
            'api_key' => 'AIzaSyFaultyKey',
            'selected_model' => 'gemini-2.0-flash',
        ], $this->superAdmin->id);
        $manager->setActiveProviderId('gemini', $this->superAdmin->id);

        // Mock 500 error from provider
        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'error' => [
                    'code' => 503,
                    'message' => 'The model is overloaded. Please try again later.',
                ],
            ], 503),
        ]);

        $service = app(AiListingCopyService::class);
        $result = $service->generateDetailed([
            'property_type' => 'Villa',
            'transaction_mode' => 'sale',
            'city' => 'Addis Ababa',
            'subcity' => 'Bole',
            'bedrooms' => 4,
            'bathrooms' => 3,
            'area_sqm' => 280,
            'price_etb' => 24000000,
        ], 'en', $this->superAdmin->id);

        // Fallback occurred cleanly without crash
        $this->assertSame('deterministic_template_fallback', $result['engine']);
        $this->assertTrue($result['is_fallback']);
        $this->assertNotNull($result['fallback_reason']);
        // Description generated by deterministic template
        $this->assertStringContainsString('4-bedroom', $result['description']);
        $this->assertStringContainsString('Bole, Addis Ababa', $result['description']);

        // Verify fallback telemetry recorded
        $this->assertDatabaseHas('ai_usage_logs', [
            'provider_id' => 'gemini',
            'status' => 'fallback',
        ]);
    }

    public function test_ai_listing_copy_service_uses_template_directly_when_ai_is_disabled(): void
    {
        $manager = app(AiProviderManager::class);
        $manager->setAiEnabled(false, $this->superAdmin->id);

        Http::fake(); // No HTTP calls should be executed

        $service = app(AiListingCopyService::class);
        $result = $service->generateDetailed([
            'property_type' => 'Apartment',
            'transaction_mode' => 'sale',
            'city' => 'Addis Ababa',
            'subcity' => 'Bole',
            'bedrooms' => 2,
            'bathrooms' => 1,
            'area_sqm' => 85,
            'price_etb' => 8500000,
        ], 'en');

        $this->assertSame('deterministic_template', $result['engine']);
        $this->assertFalse($result['is_fallback']);
        $this->assertNull($result['provider']);
        $this->assertStringContainsString('2-bedroom', $result['description']);

        Http::assertNothingSent();
    }

    public function test_audit_logging_does_not_contain_plaintext_api_keys(): void
    {
        $superSecret = 'SUPER_SECRET_KEY_NOT_IN_LOGS_999';

        $this->actingAs($this->superAdmin)->postJson(
            route('admin.settings.ai_providers.update', 'gemini'),
            [
                'api_key' => $superSecret,
                'selected_model' => 'gemini-2.0-flash',
            ]
        );

        $this->actingAs($this->superAdmin)->postJson(
            route('admin.settings.ai_providers.toggle'),
            ['enabled' => true]
        );

        $this->actingAs($this->superAdmin)->deleteJson(
            route('admin.settings.ai_providers.delete', 'gemini')
        );

        // Inspect all audit logs in database
        $logs = DB::table('audit_logs')->get();
        foreach ($logs as $log) {
            $this->assertStringNotContainsString($superSecret, (string) $log->old_values);
            $this->assertStringNotContainsString($superSecret, (string) $log->new_values);
            $this->assertStringNotContainsString($superSecret, (string) $log->reason);
        }
    }

    public function test_set_api_key_throws_exception_on_empty_or_whitespace_string(): void
    {
        $config = AiProviderConfiguration::query()->where('provider_id', 'gemini')->firstOrFail();

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('API key cannot be empty or whitespace.');

        $config->setApiKey('   ');
    }

    public function test_whitespace_api_key_submission_preserves_existing_encrypted_credential(): void
    {
        $initialKey = 'SecureInitialGroqKey999';

        $this->actingAs($this->superAdmin)->postJson(
            route('admin.settings.ai_providers.update', 'groq'),
            [
                'api_key' => $initialKey,
                'selected_model' => 'llama-3.3-70b-versatile',
            ]
        )->assertStatus(200);

        // Submit whitespace key
        $response = $this->actingAs($this->superAdmin)->postJson(
            route('admin.settings.ai_providers.update', 'groq'),
            [
                'api_key' => '     ',
                'selected_model' => 'llama-3.1-8b-instant',
            ]
        );

        $response->assertStatus(200);

        $rawRow = DB::table('ai_provider_configurations')->where('provider_id', 'groq')->first();
        $this->assertSame($initialKey, Crypt::decryptString($rawRow->api_key_encrypted));
        $this->assertSame('llama-3.1-8b-instant', $rawRow->selected_model);
    }

    public function test_provider_refresh_models_endpoint_updates_models_and_caches_response(): void
    {
        $response = $this->actingAs($this->superAdmin)->postJson(
            route('admin.settings.ai_providers.refresh_models', 'gemini')
        );

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'provider_id' => 'gemini',
        ]);

        $models = $response->json('models');
        $this->assertIsArray($models);
        $this->assertNotEmpty($models);

        // Verify tier and cost fields are present
        $firstModel = $models[0];
        $this->assertArrayHasKey('id', $firstModel);
        $this->assertArrayHasKey('tier', $firstModel);
        $this->assertArrayHasKey('tier_label', $firstModel);
        $this->assertArrayHasKey('is_free', $firstModel);

        // Verify server-side cache was populated
        $this->assertTrue(Cache::has('ai_models_catalogue:gemini'));
    }

    public function test_provider_model_catalogue_contains_free_and_paid_tier_classifications(): void
    {
        $manager = app(AiProviderManager::class);

        foreach (['gemini', 'groq', 'openrouter'] as $pId) {
            $models = $manager->getProviderModels($pId);
            $this->assertNotEmpty($models);

            foreach ($models as $m) {
                $this->assertContains($m['tier'], ['free_tier', 'free_variant', 'paid', 'unverified']);
                $this->assertIsBool($m['is_free']);
                $this->assertNotEmpty($m['tier_label']);
            }
        }
    }

    public function test_in_memory_connection_test_does_not_persist_or_leak_temporary_key(): void
    {
        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    ['content' => ['parts' => [['text' => 'ping']]]],
                ],
            ], 200),
        ]);

        $temporaryKey = 'TempKeyNeverPersistedToDb123';

        $config = AiProviderConfiguration::query()->where('provider_id', 'gemini')->first();
        $config->deleteApiKey();
        $config->connection_status = 'not_configured';
        $config->save();

        $response = $this->actingAs($this->superAdmin)->postJson(
            route('admin.settings.ai_providers.test', 'gemini'),
            [
                'api_key' => $temporaryKey,
                'model' => 'gemini-2.0-flash',
            ]
        );

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        // Verify key was NOT saved to database
        $freshConfig = AiProviderConfiguration::query()->where('provider_id', 'gemini')->first();
        $this->assertFalse($freshConfig->hasApiKey());
        $this->assertNull($freshConfig->api_key_encrypted);
        // Status remains not_configured because it was an in-memory test
        $this->assertSame('not_configured', $freshConfig->connection_status);
    }

    public function test_formats_listing_prompt_contains_factual_disclaimer_and_no_zero_hallucination_claims(): void
    {
        $adapter = new GeminiProvider;
        $reflection = new \ReflectionClass($adapter);
        $method = $reflection->getMethod('buildSystemInstruction');

        foreach (['en', 'am', 'om'] as $locale) {
            /** @var string $instruction */
            $instruction = $method->invoke($adapter, $locale);

            // Assert NO "zero-hallucination" marketing claims
            $this->assertStringNotContainsStringIgnoringCase('zero-hallucination', $instruction);
            $this->assertStringNotContainsStringIgnoringCase('zero hallucination', $instruction);

            // Assert factual review notice
            $this->assertStringContainsString('reviewed', $instruction);
            $this->assertStringContainsString('Proclamation No. 1357/2024', $instruction);
        }
    }

    public function test_ai_listing_copy_assistant_generates_afaan_oromo_copy_with_proper_instructions(): void
    {
        $manager = app(AiProviderManager::class);
        $manager->setAiEnabled(true, $this->superAdmin->id);

        $manager->saveConfiguration('groq', [
            'api_key' => 'gsk_mock_oromo_key',
            'selected_model' => 'llama-3.3-70b-versatile',
        ], $this->superAdmin->id);
        $manager->setActiveProviderId('groq', $this->superAdmin->id);

        Http::fake([
            'https://api.groq.com/openai/v1/chat/completions' => function (Request $request) {
                $body = $request->data();
                $systemMessage = $body['messages'][0]['content'] ?? '';

                // Verify Afaan Oromo instruction was passed in system prompt
                if (! str_contains($systemMessage, 'Afaan Oromo')) {
                    return Http::response(['error' => ['message' => 'Locale not set to Afaan Oromo']], 400);
                }

                return Http::response([
                    'choices' => [
                        [
                            'message' => [
                                'content' => 'Viilaa gurguraa addaa kutaa 4 qabu, Boolee Finfinnee keessatti argamu. Balʼina 280 m² qaba, jeneraateeraa fi soolaarii guutuu wajjin.',
                            ],
                        ],
                    ],
                    'usage' => [
                        'prompt_tokens' => 110,
                        'completion_tokens' => 50,
                        'total_tokens' => 160,
                    ],
                ], 200);
            },
        ]);

        $service = app(AiListingCopyService::class);
        $result = $service->generateDetailed([
            'property_type' => 'Villa',
            'transaction_mode' => 'sale',
            'city' => 'Addis Ababa',
            'subcity' => 'Bole',
            'bedrooms' => 4,
            'bathrooms' => 3,
            'area_sqm' => 280,
            'price_etb' => 24000000,
            'has_generator' => true,
            'has_solar' => true,
        ], 'om', $this->superAdmin->id);

        $this->assertSame('ai_provider', $result['engine']);
        $this->assertSame('groq', $result['provider']);
        $this->assertFalse($result['is_fallback']);
        $this->assertStringContainsString('Viilaa gurguraa', $result['description']);
        $this->assertSame(160, $result['total_tokens']);
    }

    public function test_gemini_model_catalogue_discovery_uses_header_authentication_and_excludes_key_from_url(): void
    {
        $testApiKey = 'AIzaSySecretTestKeyNeverInQueryString987';

        Http::fake([
            'https://generativelanguage.googleapis.com/v1beta/models*' => function (Request $request) use ($testApiKey) {
                // Header must be present
                if (! $request->hasHeader('x-goog-api-key', $testApiKey)) {
                    return Http::response(['error' => ['message' => 'Missing x-goog-api-key header']], 401);
                }

                // URL must NOT contain the key in query string
                if (str_contains($request->url(), 'key=') || str_contains($request->url(), $testApiKey)) {
                    return Http::response(['error' => ['message' => 'API key exposed in URL']], 400);
                }

                return Http::response([
                    'models' => [
                        [
                            'name' => 'models/gemini-2.0-flash',
                            'displayName' => 'Gemini 2.0 Flash',
                            'supportedGenerationMethods' => ['generateContent'],
                            'inputTokenLimit' => 1048576,
                        ],
                    ],
                ], 200);
            },
        ]);

        $adapter = new GeminiProvider;
        $models = $adapter->refreshModelCatalogue($testApiKey);

        $this->assertNotEmpty($models);
        $this->assertSame('gemini-2.0-flash', $models[0]['id']);

        // Assert request was properly sent via header
        Http::assertSent(function (Request $request) use ($testApiKey) {
            return $request->hasHeader('x-goog-api-key', $testApiKey)
                && ! str_contains($request->url(), 'key=')
                && ! str_contains($request->url(), $testApiKey);
        });
    }

    public function test_gemini_generation_and_connection_test_use_header_auth_and_exclude_key_from_url(): void
    {
        $testApiKey = 'AIzaSySecretGenerateKey456';

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => function (Request $request) use ($testApiKey) {
                if (! $request->hasHeader('x-goog-api-key', $testApiKey)) {
                    return Http::response(['error' => ['message' => 'Missing x-goog-api-key header']], 401);
                }
                if (str_contains($request->url(), 'key=') || str_contains($request->url(), $testApiKey)) {
                    return Http::response(['error' => ['message' => 'API key leaked in URL query']], 400);
                }

                return Http::response([
                    'candidates' => [
                        [
                            'content' => [
                                'parts' => [['text' => 'Direct header connection test passed.']],
                            ],
                            'finishReason' => 'STOP',
                        ],
                    ],
                    'usageMetadata' => [
                        'promptTokenCount' => 15,
                        'candidatesTokenCount' => 8,
                        'totalTokenCount' => 23,
                    ],
                ], 200);
            },
        ]);

        $adapter = new GeminiProvider;

        // 1. Connection Test
        $testResult = $adapter->testConnection($testApiKey, 'gemini-2.0-flash');
        $this->assertTrue($testResult->success);
        $this->assertSame('connected', $testResult->status);

        // 2. Generation Test
        $genResult = $adapter->generateCopy($testApiKey, 'gemini-2.0-flash', [
            'property_type' => 'Villa',
            'city' => 'Addis Ababa',
        ], 'en');
        $this->assertSame('gemini', $genResult->providerId);
        $this->assertSame('Direct header connection test passed.', $genResult->text);

        // Ensure no requests contained key in URL
        Http::assertSent(function (Request $request) use ($testApiKey) {
            return $request->hasHeader('x-goog-api-key', $testApiKey)
                && ! str_contains($request->url(), 'key=');
        });
    }

    public function test_provider_models_do_not_contain_universal_quota_numbers(): void
    {
        $gemini = new GeminiProvider;
        $groq = new GroqProvider;
        $openrouter = new OpenRouterProvider;

        foreach ([$gemini, $groq, $openrouter] as $adapter) {
            $models = $adapter->getAvailableModels();
            $this->assertNotEmpty($models);

            foreach ($models as $m) {
                // Must not have misleading fixed universal limits
                $this->assertStringNotContainsString('15 RPM', $m['name']);
                $this->assertStringNotContainsString('30 RPM', $m['name']);
                $this->assertStringNotContainsString('1,500 RPD', $m['name']);
                $this->assertStringNotContainsString('14,400 RPD', $m['name']);

                // Must have structured pricing and quota metadata
                $this->assertArrayHasKey('pricing', $m);
                $this->assertArrayHasKey('quota', $m);
                $this->assertArrayHasKey('provider_allowance', $m['quota']);
                $this->assertArrayHasKey('notice', $m['quota']);
                $this->assertArrayHasKey('account_quota_status', $m['quota']);

                // Must explicitly specify that account quota is not exposed via API
                $this->assertSame('not_exposed_via_api', $m['quota']['account_quota_status']);
                $this->assertNotEmpty($m['quota']['notice']);
            }
        }
    }

    public function test_provider_metadata_distinguishes_catalogue_refresh_and_pricing_verification_timestamps(): void
    {
        $manager = app(AiProviderManager::class);

        $models = $manager->getProviderModels('gemini', false);
        $this->assertNotEmpty($models);

        $config = $manager->getConfiguration('gemini');
        $this->assertNotNull($config);
        $safeConfig = $config->toSafeArray();

        $this->assertArrayHasKey('pricing_verified_at', $safeConfig);
        $this->assertSame('2026-11-11', $safeConfig['pricing_verified_at']);
        $this->assertArrayHasKey('pricing_source', $safeConfig);
        $this->assertNotNull($safeConfig['pricing_source']);
    }

    public function test_openrouter_free_variant_requires_zero_cost_pricing_metadata(): void
    {
        $testApiKey = 'sk-or-v1-mock-pricing-check';

        Http::fake([
            'https://openrouter.ai/api/v1/models' => Http::response([
                'data' => [
                    [
                        'id' => 'meta-llama/llama-3.3-70b-instruct:free',
                        'name' => 'Llama 3.3 70B Instruct (Free)',
                        'context_length' => 131072,
                        'pricing' => [
                            'prompt' => '0',
                            'completion' => '0',
                        ],
                    ],
                    [
                        'id' => 'anthropic/claude-3.5-sonnet',
                        'name' => 'Claude 3.5 Sonnet',
                        'context_length' => 200000,
                        'pricing' => [
                            'prompt' => '0.000003',
                            'completion' => '0.000015',
                        ],
                    ],
                    [
                        'id' => 'mistralai/mistral-unverified',
                        'name' => 'Mistral Unverified Model',
                        'context_length' => 32000,
                    ],
                ],
            ], 200),
        ]);

        $adapter = new OpenRouterProvider;
        $models = $adapter->refreshModelCatalogue($testApiKey);

        $this->assertCount(3, $models);

        // Free model
        $this->assertSame('free_variant', $models[0]['tier']);
        $this->assertTrue($models[0]['is_free']);
        $this->assertSame(0.0, $models[0]['pricing']['input_price_per_million']);
        $this->assertSame(0.0, $models[0]['pricing']['output_price_per_million']);

        // Paid model
        $this->assertSame('paid', $models[1]['tier']);
        $this->assertFalse($models[1]['is_free']);
        $this->assertSame(3.0, $models[1]['pricing']['input_price_per_million']);
        $this->assertSame(15.0, $models[1]['pricing']['output_price_per_million']);

        // Unverified model
        $this->assertSame('unverified', $models[2]['tier']);
        $this->assertFalse($models[2]['is_free']);
        $this->assertSame('unverified', $models[2]['pricing']['status']);
    }

    public function test_failed_catalogue_refresh_preserves_existing_models_and_credentials(): void
    {
        $manager = app(AiProviderManager::class);

        // Save a valid config
        $manager->saveConfiguration('groq', [
            'api_key' => 'gsk_mock_preexisting_key',
            'selected_model' => 'llama-3.3-70b-versatile',
        ], $this->superAdmin->id);

        $initialModels = $manager->getProviderModels('groq', false);
        $this->assertNotEmpty($initialModels);

        // Mock a failure response from Groq
        Http::fake([
            'https://api.groq.com/openai/v1/models' => Http::response(['error' => 'Service Unavailable'], 503),
        ]);

        // Attempt refresh
        $response = $this->actingAs($this->superAdmin)->postJson(
            route('admin.settings.ai_providers.refresh_models', 'groq')
        );

        $response->assertStatus(200);
        $json = $response->json();
        $this->assertTrue($json['success']);
        // Assert models were preserved and not wiped out
        $this->assertNotEmpty($json['models']);
        $this->assertSame(count($initialModels), count($json['models']));

        // Assert credentials were preserved
        $config = AiProviderConfiguration::query()->where('provider_id', 'groq')->first();
        $this->assertTrue($config->hasApiKey());
        $this->assertSame('gsk_mock_preexisting_key', $config->getApiKey());
    }
}
