<?php

namespace App\Domain\Nfe;

final readonly class NfeTotals
{
    public function __construct(
        public int $productsCents,
        public int $discountCents,
        public int $freightCents,
        public int $icmsCents,
        public int $stCents,
        public int $ipiCents,
        public int $totalCents,
    ) {}
}
