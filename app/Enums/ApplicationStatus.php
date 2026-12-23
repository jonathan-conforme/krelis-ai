<?php

namespace App\Enums;

enum ApplicationStatus: string
{
    case New = 'new';
    case Seen = 'seen';
    case Applied = 'applied';
    case Interview = 'interview';
    case Rejected = 'rejected';
    case Discarded = 'discarded';

    public function label(): string
    {
        return match ($this) {
            self::New => 'Nueva',
            self::Seen => 'Vista',
            self::Applied => 'Postulado',
            self::Interview => 'Entrevista',
            self::Rejected => 'Rechazada',
            self::Discarded => 'Descartada',
        };
    }
}
