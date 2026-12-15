<?php

namespace App\Domain\Documents;

class WhatsAppPhone
{
    public static function normalize(string $input): ?string
    {
        $number = preg_replace('/[\s().-]+/u', '', trim($input)) ?? '';
        if (preg_match('/^9[0-9]{8}$/D', $number) === 1) {
            $number = '+51'.$number;
        }

        return preg_match('/^\+[1-9][0-9]{7,14}$/D', $number) === 1 ? $number : null;
    }
}
