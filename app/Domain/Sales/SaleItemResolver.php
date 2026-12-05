<?php

namespace App\Domain\Sales;

use App\Domain\Exceptions\DomainException;
use App\Models\Product;
use App\Models\Store;

class SaleItemResolver
{
    /**
     * @param  array<int, array{product_id:int, qty:int, unit_price_cents?:int}>  $items
     */
    public function resolve(Store $store, array $items, bool $syncedFromOffline): ResolvedSaleItems
    {
        $subtotalCents = 0;
        $resolvedItems = [];
        $stockConflict = false;

        foreach ($items as $line) {
            $resolved = $this->resolveLine($store, $line, $syncedFromOffline);
            $stockConflict = $stockConflict || $resolved['stock_conflict'];
            $subtotalCents += $resolved['item']['total_cents'];
            $resolvedItems[] = $resolved['item'];
        }

        return new ResolvedSaleItems($resolvedItems, $subtotalCents, $stockConflict);
    }

    /**
     * @param  array{product_id:int, qty:int, unit_price_cents?:int}  $line
     * @return array{item: array{product:Product, qty:int, unit_price_cents:int, total_cents:int}, stock_conflict:bool}
     */
    private function resolveLine(Store $store, array $line, bool $syncedFromOffline): array
    {
        $qty = (int) $line['qty'];
        if ($qty <= 0) {
            throw new DomainException('A quantidade de cada item deve ser maior que zero.');
        }

        $product = Product::query()
            ->where('store_id', $store->id)
            ->whereKey((int) $line['product_id'])
            ->lockForUpdate()
            ->first();

        if ($product === null) {
            throw new DomainException('Um dos produtos informados não foi encontrado.');
        }

        $stockConflict = false;
        if ($product->track_stock && $product->stock_qty < $qty) {
            if ($syncedFromOffline) {
                $stockConflict = true;
            } else {
                throw new DomainException("Estoque insuficiente para {$product->displayName()}. Disponível: {$product->stock_qty}.");
            }
        }

        $unitPrice = isset($line['unit_price_cents']) && $syncedFromOffline
            ? (int) $line['unit_price_cents']
            : $product->price_cents;

        return [
            'item' => [
                'product' => $product,
                'qty' => $qty,
                'unit_price_cents' => $unitPrice,
                'total_cents' => $unitPrice * $qty,
            ],
            'stock_conflict' => $stockConflict,
        ];
    }
}
