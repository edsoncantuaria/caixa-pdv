<?php

namespace App\Domain\Sales;

use App\Domain\Audit\AuditService;
use App\Domain\Exceptions\DomainException;
use App\Domain\Stock\StockService;
use App\Events\SaleCancelled;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SaleCancellationService
{
    public function __construct(
        private readonly StockService $stock,
        private readonly AuditService $audit,
    ) {}

    public function cancel(Sale $sale, User $user, string $reason, ?string $ip = null): Sale
    {
        if (trim($reason) === '') {
            throw new DomainException('Informe o motivo do cancelamento.');
        }

        return DB::transaction(function () use ($sale, $user, $reason, $ip) {
            /** @var Sale $locked */
            $locked = Sale::query()->whereKey($sale->id)->lockForUpdate()->with(['items', 'cashRegister'])->firstOrFail();

            if ($locked->isCancelled()) {
                throw new DomainException('Esta venda já está cancelada.');
            }
            if (! $locked->cashRegister->isOpen()) {
                throw new DomainException('Não é possível cancelar uma venda de um caixa já fechado.');
            }

            $locked->update([
                'status' => Sale::STATUS_CANCELLED,
                'cancelled_at' => now(),
                'cancelled_by' => $user->id,
                'cancel_reason' => trim($reason),
            ]);

            $this->returnItemsToStock($locked, $user);

            $this->audit->log(
                $locked->store_id,
                $user,
                'sale.cancelled',
                'sale',
                $locked->id,
                ['receipt_number' => $locked->receipt_number, 'reason' => trim($reason)],
                $ip,
            );

            SaleCancelled::dispatch($locked->fresh(['items', 'payments']));

            return $locked->fresh(['items', 'payments']);
        });
    }

    private function returnItemsToStock(Sale $sale, User $user): void
    {
        foreach ($sale->items as $item) {
            if ($item->product_id === null) {
                continue;
            }

            $product = Product::find($item->product_id);
            if ($product !== null && $product->track_stock) {
                $this->stock->adjust(
                    $product,
                    $user,
                    'cancel_return',
                    $item->qty,
                    "Estorno cancelamento {$sale->formattedCode()}",
                    $sale,
                );
            }
        }
    }
}
