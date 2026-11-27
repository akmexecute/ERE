<?php

declare(strict_types=1);

namespace App\Domains\AI\DTOs;

final readonly class AiConnectionTestResult
{
    public function __construct(
        public bool $success,
        public string $status, // connected, auth_failed, invalid_model, rate_limited, unavailable, timeout, failed
        public ?string $message = null,
        public ?int $durationMs = null,
        public ?string $model = null,
        public ?array $metadata = null,
    ) {}

    public function toArray(): array
    {
        return [
            'success' => $this->success,
            'status' => $this->status,
            'message' => $this->message,
            'duration_ms' => $this->durationMs,
            'model' => $this->model,
            'metadata' => $this->metadata,
        ];
    }
}
