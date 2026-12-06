<?php

namespace App\Support;

final class WhatsappContact
{
    public static function url(?string $phone): ?string
    {
        $value = trim($phone ?? '', ' ');
        if (! preg_match('/\A\+?[0-9 ().-]+\z/', $value)) {
            return null;
        }

        $compact = str_replace([' ', '(', ')', '.', '-'], '', $value);
        if (str_starts_with($compact, '+0')) {
            return null;
        }

        $number = WorkshopInput::phone($compact);
        if (! str_starts_with($compact, '+') && ! str_starts_with($number, '62')) {
            return null;
        }

        $pattern = str_starts_with($number, '62')
            ? '/\A62[1-9][0-9]{7,12}\z/'
            : '/\A[1-9][0-9]{7,14}\z/';

        return preg_match($pattern, $number) ? 'https://wa.me/'.$number : null;
    }
}
