<?php

namespace App\Contracts;

use App\DTOs\JobPostingDTO;

interface JobSource
{
    public function name(): string;

    /**
     * @return list<JobPostingDTO>
     */
    public function fetch(): array;
}
