<?php

declare(strict_types=1);

namespace App\Domains\AI\DTOs;

final readonly class AiGenerationResult
{
    public ?string $content;

    public ?string $text;

    public function __construct(
        public bool $success,
        public string $providerId,
        public string $model,
        ?string $content = null,
        public ?int $promptTokens = null,
        public ?int $completionTokens = null,
        public ?int $totalTokens = null,
        public ?int $durationMs = null,
        public ?string $errorType = null,
        public ?string $errorMessage = null,
        public bool $isFallback = false,
        ?string $text = null,
    ) {
        $actual = $content ?? $text;
        $this->content = $actual;
        $this->text = $actual;
    }

    public function toArray(): array
    {
        return [
            'success' => $this->success,
            'provider' => $this->providerId,
            'model' => $this->model,
            'content' => $this->content,
            'prompt_tokens' => $this->promptTokens,
            'completion_tokens' => $this->completionTokens,
            'total_tokens' => $this->totalTokens,
            'duration_ms' => $this->durationMs,
            'error_type' => $this->errorType,
            'error_message' => $this->errorMessage,
            'is_fallback' => $this->isFallback,
        ];
    }
}
