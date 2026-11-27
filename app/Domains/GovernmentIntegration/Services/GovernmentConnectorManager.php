<?php

declare(strict_types=1);

namespace App\Domains\GovernmentIntegration\Services;

use App\Domains\GovernmentIntegration\Connectors\FaydaConnector;
use App\Domains\GovernmentIntegration\Connectors\MorTinConnector;
use App\Domains\GovernmentIntegration\Connectors\MotriBusinessLicenseConnector;
use App\Domains\GovernmentIntegration\Connectors\MunicipalBuildingPermitConnector;
use App\Domains\GovernmentIntegration\Connectors\MunicipalCadastreConnector;
use App\Domains\GovernmentIntegration\Contracts\GovernmentConnectorInterface;
use App\Domains\GovernmentIntegration\Models\GovernmentConnectorConfig;
use App\Domains\GovernmentIntegration\Models\GovernmentVerificationLog;
use App\Domains\User\Models\User;
use App\Domains\Verification\Models\Verification;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Str;
use InvalidArgumentException;

final class GovernmentConnectorManager
{
    /**
     * @var array<string, GovernmentConnectorInterface>
     */
    private array $connectors = [];

    public function __construct()
    {
        $this->registerConnector(new FaydaConnector);
        $this->registerConnector(new MunicipalCadastreConnector);
        $this->registerConnector(new MorTinConnector);
        $this->registerConnector(new MotriBusinessLicenseConnector);
        $this->registerConnector(new MunicipalBuildingPermitConnector);
    }

    public function registerConnector(GovernmentConnectorInterface $connector): void
    {
        $this->connectors[$connector->getIdentifier()] = $connector;
    }

    public function getConnector(string $identifier): GovernmentConnectorInterface
    {
        if (! isset($this->connectors[$identifier])) {
            throw new InvalidArgumentException("Unknown government connector [{$identifier}].");
        }

        return $this->connectors[$identifier];
    }

    /**
     * @return array<string, GovernmentConnectorInterface>
     */
    public function getRegisteredConnectors(): array
    {
        return $this->connectors;
    }

    /**
     * Get or create configuration for a connector, ensuring it defaults to disabled.
     */
    public function getOrCreateConfig(string $identifier): GovernmentConnectorConfig
    {
        $connector = $this->getConnector($identifier);

        return GovernmentConnectorConfig::query()->firstOrCreate(
            ['connector_identifier' => $identifier],
            [
                'uuid' => (string) Str::uuid(),
                'agency_name_en' => $connector->getAgencyNameEn(),
                'agency_name_am' => $connector->getAgencyNameAm(),
                'authorization_status' => 'unauthorized',
                'is_enabled' => false, // STRICTLY DEFAULT DISABLED
                'timeout_seconds' => 10,
                'fallback_mode' => 'manual_officer_queue',
            ]
        );
    }

    /**
     * Executes verification for a government reference.
     * If unauthorized, disabled, unavailable, or failed: automatically falls back to Module 07 Verification Queue.
     *
     * @param array{
     *   connector_identifier: string,
     *   reference: string,
     *   verifiable_type?: string|null,
     *   verifiable_id?: int|null,
     *   is_simulation?: bool
     * } $data
     * @return array<string, mixed>
     */
    public function verifyReference(?User $requestingUser, array $data): array
    {
        $identifier = $data['connector_identifier'];
        $connector = $this->getConnector($identifier);
        $config = $this->getOrCreateConfig($identifier);
        $rawRef = trim((string) $data['reference']);
        $maskedRef = $this->maskSensitiveReference($rawRef);
        $verifiableType = $data['verifiable_type'] ?? null;
        $verifiableId = isset($data['verifiable_id']) ? (int) $data['verifiable_id'] : null;
        $isSimulation = (bool) ($data['is_simulation'] ?? false);

        // 1. Authorization-First Check
        if (! $config->isAuthorized()) {
            $reason = "Government connector [{$identifier}] is not officially authorized by {$config->agency_name_en}.";

            $task = $this->routeToManualOfficerQueue($requestingUser, $identifier, $rawRef, $verifiableType, $verifiableId, $reason);

            $this->logVerification($identifier, $requestingUser, $verifiableType, $verifiableId, $maskedRef, 'manual_fallback_created', null, 0, [
                'reason' => $reason,
                'manual_queue_task_id' => $task->id,
            ], $isSimulation);

            return [
                'success' => false,
                'status' => 'manual_fallback_created',
                'routed_to_manual_queue' => true,
                'manual_verification_task_id' => $task->id,
                'fallback_task_id' => $task->id,
                'message' => $reason.' Request automatically routed to manual verification officer queue.',
                'masked_reference' => $maskedRef,
                'is_simulation' => false,
            ];
        }

        // 2. Operational Enablement Check
        if (! $config->is_enabled) {
            $reason = "Government connector [{$identifier}] is currently disabled by platform administrators.";

            $task = $this->routeToManualOfficerQueue($requestingUser, $identifier, $rawRef, $verifiableType, $verifiableId, $reason);

            $this->logVerification($identifier, $requestingUser, $verifiableType, $verifiableId, $maskedRef, 'manual_fallback_created', null, 0, [
                'reason' => $reason,
                'manual_queue_task_id' => $task->id,
            ], $isSimulation);

            return [
                'success' => false,
                'status' => 'manual_fallback_created',
                'routed_to_manual_queue' => true,
                'manual_verification_task_id' => $task->id,
                'fallback_task_id' => $task->id,
                'message' => $reason.' Request automatically routed to manual verification officer queue.',
                'masked_reference' => $maskedRef,
                'is_simulation' => false,
            ];
        }

        // 3. SSRF Protection on Endpoint URL
        $endpoint = $config->api_endpoint_url;
        if (! $this->isSafeEndpointUrl($endpoint)) {
            $reason = "Configured endpoint URL for [{$identifier}] failed SSRF security validation.";

            $task = $this->routeToManualOfficerQueue($requestingUser, $identifier, $rawRef, $verifiableType, $verifiableId, $reason);

            return [
                'success' => false,
                'status' => 'manual_fallback_created',
                'routed_to_manual_queue' => true,
                'manual_verification_task_id' => $task->id,
                'fallback_task_id' => $task->id,
                'message' => $reason.' Request routed to manual review.',
                'masked_reference' => $maskedRef,
                'is_simulation' => false,
            ];
        }

        // 4. Execute Real Connector Call
        $result = $connector->verify($config, array_merge($data, ['reference' => $rawRef]));

        // Log result
        $this->logVerification(
            $identifier,
            $requestingUser,
            $verifiableType,
            $verifiableId,
            $maskedRef,
            $result['status'],
            $result['http_status'],
            $result['latency_ms'],
            $result['data'],
            $isSimulation
        );

        // 5. If API fails, times out, or reports auth error: automatically route to manual officer queue
        if (! $result['success'] || in_array($result['status'], ['timeout', 'connection_failed', 'api_error', 'auth_error'], true)) {
            $reason = "Government API error: {$result['message']}";
            $task = $this->routeToManualOfficerQueue($requestingUser, $identifier, $rawRef, $verifiableType, $verifiableId, $reason);

            return [
                'success' => false,
                'status' => 'api_unavailable_queued_manual',
                'routed_to_manual_queue' => true,
                'manual_verification_task_id' => $task->id,
                'fallback_task_id' => $task->id,
                'message' => 'Government registry temporarily unavailable. Request queued for manual officer verification.',
                'masked_reference' => $maskedRef,
                'is_simulation' => $isSimulation,
            ];
        }

        return [
            'success' => $result['success'],
            'status' => $result['status'],
            'verified' => $result['verified'],
            'routed_to_manual_queue' => false,
            'message' => $result['message'],
            'masked_reference' => $maskedRef,
            'data' => $result['data'],
            'http_status' => $result['http_status'],
            'latency_ms' => $result['latency_ms'],
            'is_simulation' => $isSimulation,
        ];
    }

    /**
     * Creates or reuses a real Verification task in Module 07 Verification Queue.
     * Prevents unlimited duplicate tasks.
     */
    public function routeToManualOfficerQueue(
        ?User $requestingUser,
        string $connectorIdentifier,
        string $reference,
        ?string $verifiableType,
        ?int $verifiableId,
        string $fallbackReason
    ): Verification {
        $type = $verifiableType ?: (User::class);
        $id = $verifiableId ?: ($requestingUser ? $requestingUser->id : 1);

        // Check for existing open/pending task to prevent duplicate task spam
        $existing = Verification::query()
            ->where('verifiable_type', $type)
            ->where('verifiable_id', $id)
            ->where('verification_method', $connectorIdentifier)
            ->where('status', 'pending')
            ->first();

        if ($existing) {
            return $existing;
        }

        return Verification::query()->create([
            'uuid' => (string) Str::uuid(),
            'verifiable_type' => $type,
            'verifiable_id' => $id,
            'requested_by_user_id' => $requestingUser?->id,
            'requested_level' => 2,
            'verification_method' => $connectorIdentifier,
            'verification_reference' => $this->maskSensitiveReference($reference),
            'evidence_type' => 'government_gateway_fallback',
            'status' => 'pending',
            'internal_officer_notes' => "Automatic fallback from Government Gateway: {$fallbackReason}",
        ]);
    }

    /**
     * SSRF Protection: Ensures endpoint is an approved URL and does not target loopback/private IP ranges.
     */
    public function isSafeEndpointUrl(?string $url): bool
    {
        if (empty($url) || ! filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }

        $parsed = parse_url($url);
        $scheme = strtolower($parsed['scheme'] ?? '');
        $host = strtolower($parsed['host'] ?? '');

        if (! in_array($scheme, ['https', 'http'], true)) {
            return false;
        }

        // Strictly block link-local metadata endpoints
        if (str_starts_with($host, '169.254.')) {
            return false;
        }

        // Strictly block private RFC1918 IP addresses
        if (str_starts_with($host, '10.') || str_starts_with($host, '192.168.') || preg_match('/^172\.(1[6-9]|2[0-9]|3[0-1])\./', $host)) {
            return false;
        }

        // Strictly block loopback
        if (in_array($host, ['127.0.0.1', '::1', '0.0.0.0'], true)) {
            return false;
        }

        return true;
    }

    public function maskSensitiveReference(string $reference): string
    {
        $trimmed = trim($reference);
        $len = strlen($trimmed);
        if ($len <= 4) {
            return '****';
        }

        $visibleStart = min(3, (int) floor($len / 4));
        $visibleEnd = min(4, (int) floor($len / 4));

        return substr($trimmed, 0, $visibleStart).str_repeat('*', max(3, $len - $visibleStart - $visibleEnd)).substr($trimmed, -$visibleEnd);
    }

    private function logVerification(
        string $connectorIdentifier,
        ?User $requestingUser,
        ?string $verifiableType,
        ?int $verifiableId,
        string $maskedRef,
        string $resolutionStatus,
        ?int $httpStatus,
        int $latencyMs,
        array $sanitizedData,
        bool $isSimulation
    ): GovernmentVerificationLog {
        return GovernmentVerificationLog::query()->create([
            'uuid' => (string) Str::uuid(),
            'connector_identifier' => $connectorIdentifier,
            'requesting_user_id' => $requestingUser?->id,
            'verifiable_type' => $verifiableType,
            'verifiable_id' => $verifiableId,
            'external_reference_masked' => $maskedRef,
            'resolution_status' => $resolutionStatus,
            'http_status' => $httpStatus,
            'latency_ms' => $latencyMs,
            'sanitized_response_json' => $sanitizedData,
            'is_simulation' => $isSimulation,
            'ip_address' => Request::ip() ?? '127.0.0.1',
            'created_at' => now(),
        ]);
    }
}
