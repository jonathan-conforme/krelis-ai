<?php

namespace App\Enums;

enum JobCategory: string
{
    case Fullstack = 'fullstack';
    case Teaching = 'teaching';

    public function label(): string
    {
        return match ($this) {
            self::Fullstack => 'Full Stack',
            self::Teaching => 'Docencia',
        };
    }
}
