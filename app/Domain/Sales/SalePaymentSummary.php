<?php

namespace App\Domain\Sales;

final class SalePaymentSummary
{
    /**
     * @param  array<int, array{method:string, amount_cents:int, installments:int, provider:string, provider_ref:?string}>  $normalizedPayments
     * @param  array<int, array{number:int, total_installments:int, amount_cents:int, due_date:string}>  $normalizedReceivables
     */
    public function __construct(
        public readonly int $paidCents,
        public readonly int $changeCents,
        public readonly int $balanceCents = 0,
        public readonly string $status = 'completed',
        public readonly array $normalizedPayments = [],
        public readonly array $normalizedReceivables = [],
    ) {}
}
