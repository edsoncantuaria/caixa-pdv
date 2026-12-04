<?php

namespace App\Domain\Stock;

use App\Domain\Audit\AuditService;
use App\Domain\Exceptions\DomainException;
use App\Events\LowStockDetected;
use App\Models\Product;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class StockService
{
    public function __construct(private readonly AuditService $audit) {}

    public function adjust(
        Product $product,
        User $user,
        string $type,
        int $qty,
        ?string $reason = null,
        ?Sale $sale = null,
        bool $allowNegative = false,
    ): StockMovement {
        if (! in_array($type, ['in', 'out', 'adjustment', 'sale', 'cancel_return', 'inventory'], true)) {
            throw new DomainException('Tipo de movimentação de estoque inválido.');
        }

        return DB::transaction(function () use ($product, $user, $type, $qty, $reason, $sale, $allowNegative) {
            /** @var Product $locked */
            $locked = Product::query()->whereKey($product->id)->lockForUpdate()->firstOrFail();

            $delta = match ($type) {
                'in', 'cancel_return' => abs($qty),
                'out', 'sale' => -abs($qty),
                'inventory' => $qty - $locked->stock_qty,
                default => $qty,
            };

            $next = $locked->stock_qty + $delta;
            if (! $allowNegative && $next < 0) {
                throw new DomainException("Estoque insuficiente para {$locked->displayName()}. Disponível: {$locked->stock_qty}.");
            }

            $locked->stock_qty = $next;
            $locked->save();

            $movement = StockMovement::create([
                'store_id' => $locked->store_id,
                'product_id' => $locked->id,
                'user_id' => $user->id,
                'sale_id' => $sale?->id,
                'type' => $type,
                'qty_delta' => $delta,
                'balance_after' => $next,
                'reason' => $reason,
                'created_at' => now(),
            ]);

            if (in_array($type, ['adjustment', 'inventory'], true)) {
                $this->audit->log(
                    $locked->store_id,
                    $user,
                    'stock.adjusted',
                    'product',
                    $locked->id,
                    ['type' => $type, 'delta' => $delta, 'balance_after' => $next, 'reason' => $reason],
                );
            }

            if ($locked->isLowStock() && $delta < 0) {
                LowStockDetected::dispatch($locked);
            }

            return $movement;
        });
    }
}
