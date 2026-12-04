<?php

namespace App\Domain\Support;

use InvalidArgumentException;

final class Money
{
    public static function format(int $cents, bool $withSymbol = true): string
    {
        $negative = $cents < 0;
        $abs = abs($cents);
        $formatted = number_format($abs / 100, 2, ',', '.');
        $prefix = $withSymbol ? 'R$ ' : '';

        return ($negative ? '-' : '').$prefix.$formatted;
    }

    public static function parseToCents(string|int|float|null $value): int
    {
        if ($value === null || $value === '') {
            return 0;
        }
        if (is_int($value)) {
            return $value;
        }
        $clean = trim(str_replace(['R$', ' '], '', (string) $value));
        if ($clean === '') {
            return 0;
        }
        if (str_contains($clean, ',')) {
            $clean = str_replace('.', '', $clean);
            $clean = str_replace(',', '.', $clean);
        }
        if (! is_numeric($clean)) {
            throw new InvalidArgumentException("Valor monetário inválido: {$value}");
        }

        return (int) round(((float) $clean) * 100);
    }
}
