<?php

namespace App\Domain\Sales;

final class SalePaymentSummary
{
    public function __construct(
        public readonly int $paidCents,
        public readonly int $changeCents,
    ) {}
}
