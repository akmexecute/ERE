<?php

declare(strict_types=1);

namespace App\Domains\GovernmentIntegration\Contracts;

use App\Domains\GovernmentIntegration\Models\GovernmentConnectorConfig;

interface GovernmentConnectorInterface
{
    public function getIdentifier(): string;

    public function getAgencyNameEn(): string;

    public function getAgencyNameAm(): string;

    /**
     * @param  array<string, mixed>  $parameters
     * @return array{
     *   success: bool,
     *   status: string,
     *   verified: bool,
     *   external_reference: string,
     *   message: string,
     *   data: array<string, mixed>,
     *   http_status: int,
     *   latency_ms: int
     * }
     */
    public function verify(GovernmentConnectorConfig $config, array $parameters): array;
}
