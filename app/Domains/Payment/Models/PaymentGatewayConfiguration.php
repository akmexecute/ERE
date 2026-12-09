<?php

declare(strict_types=1);

namespace App\Domains\Payment\Models;

use App\Domains\User\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

final class PaymentGatewayConfiguration extends Model
{
    use HasUuids;

    protected $table = 'payment_gateway_configurations';

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    protected $fillable = [
        'uuid',
        'provider',
        'display_name',
        'is_enabled',
        'mode',
        'credentials_encrypted',
        'endpoint_url',
        'timeout_seconds',
        'credentials_updated_at',
        'last_tested_at',
        'last_test_status',
        'last_test_message',
        'updated_by_user_id',
    ];

    /**
     * Never expose encrypted credential payload when serialized.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'credentials_encrypted',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'timeout_seconds' => 'integer',
            'credentials_updated_at' => 'datetime',
            'last_tested_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        self::creating(function (self $model): void {
            if (empty($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }
        });
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by_user_id');
    }

    /**
     * Encrypt and store gateway credential map cleanly.
     *
     * @param  array<string, string|null>  $credentials
     */
    public function setCredentials(array $credentials): void
    {
        $clean = [];
        foreach ($credentials as $key => $value) {
            $trimmed = trim((string) ($value ?? ''));
            if ($trimmed !== '') {
                $clean[(string) $key] = $trimmed;
            }
        }

        if ($clean === []) {
            $this->credentials_encrypted = null;
            $this->credentials_updated_at = now();

            return;
        }

        $this->credentials_encrypted = Crypt::encryptString((string) json_encode($clean, JSON_THROW_ON_ERROR));
        $this->credentials_updated_at = now();
    }

    /**
     * Decrypt credential map safely without leaking errors or secrets.
     *
     * @return array<string, string>
     */
    public function getCredentials(): array
    {
        if (empty($this->credentials_encrypted)) {
            return [];
        }

        try {
            $decoded = json_decode(Crypt::decryptString($this->credentials_encrypted), true, 512, JSON_THROW_ON_ERROR);

            return is_array($decoded) ? $decoded : [];
        } catch (DecryptException|\JsonException $e) {
            Log::error("Decryption failed for payment gateway [{$this->provider}]: {$e->getMessage()}");

            return [];
        }
    }

    /**
     * Return safe masked preview values for Admin UI rendering.
     *
     * @param  array<int, string>  $secretKeys
     * @return array<string, array{configured: bool, masked: string}>
     */
    public function maskedCredentials(array $secretKeys): array
    {
        $raw = $this->getCredentials();
        $result = [];

        foreach ($raw as $key => $value) {
            $val = (string) $value;
            $isSecret = in_array($key, $secretKeys, true);

            if ($val === '') {
                continue;
            }

            if ($isSecret) {
                $len = mb_strlen($val);
                $tail = $len >= 4 ? mb_substr($val, -4) : $val;
                $prefix = $len >= 10 ? mb_substr($val, 0, 4).'••••' : '••••••••';
                $masked = $len <= 4 ? '••••' : $prefix.$tail;
            } else {
                $masked = $val;
            }

            $result[$key] = [
                'configured' => true,
                'masked' => $masked,
            ];
        }

        return $result;
    }
}
