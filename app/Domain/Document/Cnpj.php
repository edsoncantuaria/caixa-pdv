<?php

namespace App\Domain\Document;

final class Cnpj
{
    public static function digits(?string $value): string
    {
        return preg_replace('/\D/', '', (string) $value) ?? '';
    }

    public static function isValid(?string $value): bool
    {
        $digits = self::digits($value);

        if (strlen($digits) !== 14 || preg_match('/^(\d)\1{13}$/', $digits) === 1) {
            return false;
        }

        foreach ([12, 13] as $length) {
            if ((int) $digits[$length] !== self::checkDigit(substr($digits, 0, $length))) {
                return false;
            }
        }

        return true;
    }

    public static function format(string $value): string
    {
        $d = self::digits($value);

        return strlen($d) === 14
            ? sprintf('%s.%s.%s/%s-%s', substr($d, 0, 2), substr($d, 2, 3), substr($d, 5, 3), substr($d, 8, 4), substr($d, 12, 2))
            : $value;
    }

    private static function checkDigit(string $base): int
    {
        $weights = strlen($base) === 12 ? [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2] : [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
        $sum = 0;
        foreach (str_split($base) as $i => $digit) {
            $sum += (int) $digit * $weights[$i];
        }
        $rest = $sum % 11;

        return $rest < 2 ? 0 : 11 - $rest;
    }
}
