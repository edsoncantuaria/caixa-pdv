<?php

namespace App\Domain\Sales;

use App\Domain\Audit\AuditService;
use App\Domain\Exceptions\DomainException;
use App\Domain\Stock\StockService;
use App\Events\SaleCancelled;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleInstallment;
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
            $locked = $this->lockSale($sale);
            $this->guardCancellable($locked);
            $this->markAsCancelled($locked, $user, $reason);
            $this->returnItemsToStock($locked, $user);
            $this->auditCancellation($locked, $user, $reason, $ip);

            SaleCancelled::dispatch($locked->fresh(['items', 'payments']));

            return $locked->fresh(['items', 'payments']);
        });
    }

    private function lockSale(Sale $sale): Sale
    {
        /** @var Sale $locked */
        $locked = Sale::query()->whereKey($sale->id)->lockForUpdate()->with(['items', 'cashRegister', 'installments'])->firstOrFail();

        return $locked;
    }

    private function guardCancellable(Sale $sale): void
    {
        if ($sale->isCancelled()) {
            throw new DomainException('Esta venda já está cancelada.');
        }

        if ($sale->isWrittenOff()) {
            throw new DomainException('Esta venda foi encerrada por perda e não pode ser cancelada.');
        }

        $hasPaidInstallment = $sale->installments
            ->where('kind', SaleInstallment::KIND_RECEIVABLE)
            ->where('status', SaleInstallment::STATUS_PAID)
            ->isNotEmpty();

        if ($hasPaidInstallment) {
            throw new DomainException(
                'Não é possível cancelar esta venda porque já houve recebimento de parcela. Para devolução ao cliente, registre uma sangria no caixa atual com justificativa e faça o ajuste de entrada no estoque.'
            );
        }

        if (! $sale->cashRegister->isOpen()) {
            throw new DomainException('Não é possível cancelar uma venda de um caixa já fechado.');
        }
    }

    private function markAsCancelled(Sale $sale, User $user, string $reason): void
    {
        $sale->update([
            'status' => Sale::STATUS_CANCELLED,
            'balance_cents' => 0,
            'cancelled_at' => now(),
            'cancelled_by' => $user->id,
            'cancel_reason' => trim($reason),
        ]);

        $sale->installments()
            ->whereIn('status', [SaleInstallment::STATUS_PENDING, SaleInstallment::STATUS_SCHEDULED])
            ->update(['status' => SaleInstallment::STATUS_CANCELLED]);
    }

    private function auditCancellation(Sale $sale, User $user, string $reason, ?string $ip): void
    {
        $this->audit->log(
            $sale->store_id,
            $user,
            'sale.cancelled',
            'sale',
            $sale->id,
            ['receipt_number' => $sale->receipt_number, 'reason' => trim($reason)],
            $ip,
        );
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
