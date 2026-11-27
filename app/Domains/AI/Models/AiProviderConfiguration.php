<?php

declare(strict_types=1);

namespace App\Domains\AI\Models;

use App\Domains\User\Models\User;
use App\Support\Traits\Auditable;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;

final class AiProviderConfiguration extends Model
{
    use Auditable;

    public const string STATUS_NOT_CONFIGURED = 'not_configured';

    public const string STATUS_NOT_TESTED = 'not_tested';

    public const string STATUS_CONNECTED = 'connected';

    public const string STATUS_MOCK_TESTED = 'mock_tested';

    public const string STATUS_AUTH_FAILED = 'auth_failed';

    public const string STATUS_INVALID_MODEL = 'invalid_model';

    public const string STATUS_RATE_LIMITED = 'rate_limited';

    public const string STATUS_UNAVAILABLE = 'unavailable';

    public const string STATUS_TIMEOUT = 'timeout';

    public const string STATUS_FAILED = 'failed';

    protected $table = 'ai_provider_configurations';

    protected $fillable = [
        'provider_id',
        'provider_name',
        'api_key_encrypted',
        'selected_model',
        'available_models',
        'connection_status',
        'last_error_message',
        'last_tested_at',
        'last_connected_at',
        'credential_updated_at',
        'metadata',
        'updated_by',
    ];

    /**
     * Prevent encrypted secret from ever being accidentally serialized in JSON or array responses.
     */
    protected $hidden = [
        'api_key_encrypted',
    ];

    protected function casts(): array
    {
        return [
            'available_models' => 'array',
            'metadata' => 'array',
            'last_tested_at' => 'datetime',
            'last_connected_at' => 'datetime',
            'credential_updated_at' => 'datetime',
        ];
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Decrypt and return the API key. Fails closed on any decryption error.
     */
    public function getApiKey(): ?string
    {
        if (empty($this->api_key_encrypted)) {
            return null;
        }

        try {
            return Crypt::decryptString($this->api_key_encrypted);
        } catch (DecryptException $e) {
            Log::error("Decryption failed for AI provider [{$this->provider_id}]: ".$e->getMessage());

            $this->updateQuietly([
                'connection_status' => self::STATUS_FAILED,
                'last_error_message' => 'Stored credential decryption failed. Please re-enter the API key.',
            ]);

            return null;
        }
    }

    /**
     * Encrypt and store a new API key. Strictly rejects empty or whitespace-only strings.
     * Deletion of an existing key must only be performed via deleteApiKey().
     */
    public function setApiKey(string $plainKey): void
    {
        $trimmed = trim($plainKey);

        if ($trimmed === '') {
            throw new \InvalidArgumentException('API key cannot be empty or whitespace.');
        }

        $this->api_key_encrypted = Crypt::encryptString($trimmed);
        $this->credential_updated_at = now();
        $this->connection_status = self::STATUS_NOT_TESTED;
        $this->last_error_message = null;
    }

    /**
     * Explicitly remove the stored API key and reset connection status.
     */
    public function deleteApiKey(): void
    {
        $this->api_key_encrypted = null;
        $this->credential_updated_at = null;
        $this->connection_status = self::STATUS_NOT_CONFIGURED;
        $this->last_error_message = null;
    }

    public function hasApiKey(): bool
    {
        return ! empty($this->api_key_encrypted);
    }

    public function getMaskedKey(): ?string
    {
        return $this->hasApiKey() ? '••••••••••••••••••••' : null;
    }

    /**
     * Return safe metadata representation for frontend consumption (zero secrets exposed).
     */
    public function toSafeArray(bool $isActive = false): array
    {
        return [
            'provider_id' => $this->provider_id,
            'provider_name' => $this->provider_name,
            'selected_model' => $this->selected_model,
            'available_models' => $this->available_models ?? [],
            'has_api_key' => $this->hasApiKey(),
            'masked_key' => $this->getMaskedKey(),
            'masked_api_key' => $this->getMaskedKey(),
            'connection_status' => $this->connection_status,
            'last_error_message' => $this->last_error_message,
            'last_tested_at' => $this->last_tested_at?->toIso8601String(),
            'last_connected_at' => $this->last_connected_at?->toIso8601String(),
            'credential_updated_at' => $this->credential_updated_at?->toIso8601String(),
            'catalogue_refreshed_at' => $this->metadata['catalogue_refreshed_at'] ?? $this->updated_at?->toIso8601String(),
            'pricing_verified_at' => $this->metadata['pricing_verified_at'] ?? '2026-11-11',
            'pricing_source' => $this->metadata['pricing_source'] ?? match ($this->provider_id) {
                'gemini' => 'Google AI Studio Pricing (https://ai.google.dev/gemini-api/docs/pricing)',
                'groq' => 'Groq Official Pricing (https://groq.com/pricing)',
                'openrouter' => 'OpenRouter Public API & Catalog (https://openrouter.ai/models)',
                default => 'Official Provider Documentation',
            },
            'metadata' => $this->metadata ?? [],
            'is_active' => $isActive,
        ];
    }
}
