<?php

namespace App\Domain\Sales;

use App\Models\Store;
use App\Models\User;
use Illuminate\Support\Carbon;

final class SaleDraft
{
    /**
     * @param  array<int, array{product_id:int, qty:int, unit_price_cents?:int}>  $items
     * @param  array<int, array{method:string, amount_cents:int, installments?:int, provider?:string, provider_ref?:string}>  $payments
     * @param  array<int, array{amount_cents:int, due_date:string}>  $receivables
     */
    public function __construct(
        public readonly Store $store,
        public readonly User $operator,
        public readonly array $items,
        public readonly array $payments,
        public readonly int $discountCents = 0,
        public readonly ?string $customerName = null,
        public readonly ?string $notes = null,
        public readonly ?string $clientUuid = null,
        public readonly bool $syncedFromOffline = false,
        public readonly ?Carbon $soldAt = null,
        public readonly ?string $ip = null,
        public readonly array $receivables = [],
    ) {}
}
