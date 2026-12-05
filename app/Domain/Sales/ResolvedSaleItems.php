<?php

namespace App\Domain\Sales;

use App\Models\Product;

final class ResolvedSaleItems
{
    /**
     * @param  array<int, array{product:Product, qty:int, unit_price_cents:int, total_cents:int}>  $items
     */
    public function __construct(
        public readonly array $items,
        public readonly int $subtotalCents,
        public readonly bool $stockConflict,
    ) {}
}
