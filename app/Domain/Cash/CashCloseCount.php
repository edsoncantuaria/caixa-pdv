<?php

namespace App\Domain\Cash;

final class CashCloseCount
{
    /**
     * @param  array<string, int>  $countedByMethod
     */
    public function __construct(
        public readonly array $countedByMethod,
        public readonly int $totalExpectedCents,
        public readonly int $totalCountedCents,
    ) {}

    public function differenceCents(): int
    {
        return $this->totalCountedCents - $this->totalExpectedCents;
    }
}
