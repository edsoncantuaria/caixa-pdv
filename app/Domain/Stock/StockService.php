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
    private const MOVEMENT_TYPES = ['in', 'out', 'adjustment', 'sale', 'cancel_return', 'inventory'];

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
        $this->guardType($type);

        return DB::transaction(function () use ($product, $user, $type, $qty, $reason, $sale, $allowNegative) {
            $locked = $this->lockProduct($product);
            $delta = $this->deltaFor($type, $qty, $locked->stock_qty);
            $next = $locked->stock_qty + $delta;

            if (! $allowNegative && $next < 0) {
                throw new DomainException("Estoque insuficiente para {$locked->displayName()}. Disponível: {$locked->stock_qty}.");
            }

            $locked->stock_qty = $next;
            $locked->save();

            $movement = $this->createMovement($locked, $user, $type, $delta, $next, $reason, $sale);

            $this->auditAdjustment($locked, $user, $type, $delta, $next, $reason);
            $this->notifyLowStock($locked, $delta);

            return $movement;
        });
    }

    private function guardType(string $type): void
    {
        if (! in_array($type, self::MOVEMENT_TYPES, true)) {
            throw new DomainException('Tipo de movimentação de estoque inválido.');
        }
    }

    private function lockProduct(Product $product): Product
    {
        /** @var Product $locked */
        $locked = Product::query()->whereKey($product->id)->lockForUpdate()->firstOrFail();

        return $locked;
    }

    private function deltaFor(string $type, int $qty, int $currentStock): int
    {
        return match ($type) {
            'in', 'cancel_return' => abs($qty),
            'out', 'sale' => -abs($qty),
            'inventory' => $qty - $currentStock,
            default => $qty,
        };
    }

    private function createMovement(
        Product $product,
        User $user,
        string $type,
        int $delta,
        int $balanceAfter,
        ?string $reason,
        ?Sale $sale,
    ): StockMovement {
        return StockMovement::create([
            'store_id' => $product->store_id,
            'product_id' => $product->id,
            'user_id' => $user->id,
            'sale_id' => $sale?->id,
            'type' => $type,
            'qty_delta' => $delta,
            'balance_after' => $balanceAfter,
            'reason' => $reason,
            'created_at' => now(),
        ]);
    }

    private function auditAdjustment(Product $product, User $user, string $type, int $delta, int $balanceAfter, ?string $reason): void
    {
        if (! in_array($type, ['adjustment', 'inventory'], true)) {
            return;
        }

        $this->audit->log(
            $product->store_id,
            $user,
            'stock.adjusted',
            'product',
            $product->id,
            ['type' => $type, 'delta' => $delta, 'balance_after' => $balanceAfter, 'reason' => $reason],
        );
    }

    private function notifyLowStock(Product $product, int $delta): void
    {
        if ($product->isLowStock() && $delta < 0) {
            LowStockDetected::dispatch($product);
        }
    }
}
