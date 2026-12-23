<?php

namespace App\DTOs;

use Carbon\CarbonImmutable;

readonly class JobPostingDTO
{
    public function __construct(
        public string $title,
        public ?string $company,
        public ?string $location,
        public bool $remote,
        public string $url,
        public string $source,
        public string $description = '',
        public ?CarbonImmutable $postedAt = null,
    ) {}

    public function hash(): string
    {
        $raw = implode('|', [
            mb_strtolower(trim($this->title)),
            mb_strtolower(trim((string) $this->company)),
            mb_strtolower(trim($this->url)),
        ]);

        return sha1($raw);
    }
}
