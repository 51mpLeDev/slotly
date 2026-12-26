<?php

namespace App\Support;

class Phone
{
    public static function normalize(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if ($digits === '') {
            return '';
        }

        if (strlen($digits) === 11 && in_array($digits[0], ['7', '8'], true)) {
            return '+7'.substr($digits, 1);
        }

        if (strlen($digits) === 10 && $digits[0] !== '0') {
            return '+7'.$digits;
        }

        return '+'.$digits;
    }

    public static function isValid(string $phone): bool
    {
        return (bool) preg_match('/^\+7\d{10}$/', self::normalize($phone));
    }
}
