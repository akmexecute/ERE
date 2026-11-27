<?php

declare(strict_types=1);

namespace App\Domains\GovernmentIntegration\Models;

use App\Support\Traits\Auditable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

final class GovernmentConnectorConfig extends Model
{
    use Auditable, HasUuids;

    protected $table = 'government_connector_configs';

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    public const array CONNECTORS = [
        'fayda_national_id',
        'municipal_land_cadastre',
        'mor_tin_registry',
        'motri_business_license',
        'municipal_building_permit',
    ];

    protected $fillable = [
        'uuid',
        'connector_identifier',
        'agency_name_en',
        'agency_name_am',
        'authorization_status',
        'authorization_reference',
        'authorized_by',
        'authorized_at',
        'is_enabled',
        'api_endpoint_url',
        'timeout_seconds',
        'credentials_encrypted',
        'fallback_mode',
        'last_connected_at',
        'last_error_message',
        'metadata',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'timeout_seconds' => 'integer',
        'authorized_at' => 'datetime',
        'last_connected_at' => 'datetime',
        'metadata' => 'array',
    ];

    protected $hidden = [
        'credentials_encrypted',
    ];

    public function isAuthorized(): bool
    {
        return $this->authorization_status === 'authorized' && ! empty($this->authorization_reference);
    }

    public function displayName(): string
    {
        $locale = app()->getLocale();
        if ($locale === 'am' && ! empty($this->agency_name_am)) {
            return $this->agency_name_am;
        }

        return $this->agency_name_en ?? ucwords(str_replace('_', ' ', (string) $this->connector_identifier));
    }

    public function isOperable(): bool
    {
        return $this->is_enabled && $this->isAuthorized() && ! empty($this->api_endpoint_url);
    }

    public function setCredentials(string $credentials): void
    {
        $this->credentials_encrypted = Crypt::encryptString(trim($credentials));
    }

    public function getCredentials(): ?string
    {
        if (empty($this->credentials_encrypted)) {
            return null;
        }

        try {
            return Crypt::decryptString($this->credentials_encrypted);
        } catch (\Throwable) {
            return null;
        }
    }
}
