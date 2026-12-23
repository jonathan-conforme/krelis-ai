<?php

namespace App\Support;

class Phone
{
    public static function normalize(?string $phone): ?string
    {
        if (! $phone) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $phone);

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '593')) {
            $digits = '0'.substr($digits, 3);
        }

        return $digits;
    }
}
