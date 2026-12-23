<?php

namespace App\DTOs;

readonly class AIResponse
{
    public function __construct(
        public string $content,
        public string $provider,
        public string $model,
        public ?int $promptTokens = null,
        public ?int $completionTokens = null,
        public array $raw = [],
    ) {}
}
