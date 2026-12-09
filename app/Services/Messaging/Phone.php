<?php

namespace App\Services\Messaging;

class Phone
{
    /** Digits in international form without the plus sign (Nigerian numbers: 0803... becomes 234803...), or null. */
    public static function normalize(?string $phone, string $defaultCountry = '234'): ?string
    {
        $d = preg_replace('/\D+/', '', (string) $phone);
        if ($d === '') {
            return null;
        }
        if (str_starts_with($d, '00')) {
            $d = substr($d, 2);
        }
        if (str_starts_with($d, $defaultCountry) && strlen($d) >= 12) {
            return $d;
        }
        if (str_starts_with($d, '0') && strlen($d) === 11) {
            return $defaultCountry . substr($d, 1);
        }
        if (strlen($d) === 10) {
            return $defaultCountry . $d;
        }

        return strlen($d) >= 11 ? $d : null;
    }

    public static function e164(?string $phone): ?string
    {
        $n = self::normalize($phone);

        return $n ? '+' . $n : null;
    }
}
