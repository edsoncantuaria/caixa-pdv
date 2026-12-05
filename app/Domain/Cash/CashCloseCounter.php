<?php

namespace App\Domain\Cash;

use App\Domain\Exceptions\DomainException;
use App\Models\SalePayment;

class CashCloseCounter
{
    /**
     * @param  array<string, int>  $expectedByMethod
     * @param  array<string, int>  $countedByMethod
     */
    public function count(array $expectedByMethod, array $countedByMethod): CashCloseCount
    {
        $normalizedCounted = [];
        $totalExpected = 0;
        $totalCounted = 0;

        foreach (array_keys(SalePayment::METHODS) as $method) {
            $expected = (int) ($expectedByMethod[$method] ?? 0);
            $counted = (int) ($countedByMethod[$method] ?? $expected);

            if ($counted < 0) {
                throw new DomainException('O valor contado não pode ser negativo.');
            }

            $normalizedCounted[$method] = $counted;
            $totalExpected += $expected;
            $totalCounted += $counted;
        }

        return new CashCloseCount($normalizedCounted, $totalExpected, $totalCounted);
    }
}
