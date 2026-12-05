<?php

namespace App\Domain\Sales;

use App\Domain\Audit\AuditService;
use App\Domain\Cash\CashRegisterService;
use App\Domain\Exceptions\DomainException;
use App\Domain\Stock\StockService;
use App\Events\SaleCancelled;
use App\Events\SaleCreated;
use App\Models\CashRegister;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SalePayment;
use App\Models\Store;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SaleService
{
    public function __construct(
        private readonly CashRegisterService $cashRegisters,
        private readonly StockService $stock,
        private readonly AuditService $audit,
        private readonly SaleItemResolver $itemResolver,
        private readonly SalePaymentValidator $paymentValidator,
    ) {}

    /**
     * @param  array<int, array{product_id:int, qty:int, unit_price_cents?:int}>  $items
     * @param  array<int, array{method:string, amount_cents:int, provider?:string, provider_ref?:string}>  $payments
     */
    public function create(
        Store $store,
        User $operator,
        array $items,
        array $payments,
        int $discountCents = 0,
        ?string $customerName = null,
        ?string $notes = null,
        ?string $clientUuid = null,
        bool $syncedFromOffline = false,
        ?Carbon $soldAt = null,
        ?string $ip = null,
    ): Sale {
        if ($items === []) {
            throw new DomainException('Adicione ao menos um item para concluir a venda.');
        }
        if ($payments === []) {
            throw new DomainException('Informe ao menos uma forma de pagamento.');
        }
        if ($discountCents < 0) {
            throw new DomainException('O desconto não pode ser negativo.');
        }

        $draft = new SaleDraft(
            store: $store,
            operator: $operator,
            items: $items,
            payments: $payments,
            discountCents: $discountCents,
            customerName: $customerName,
            notes: $notes,
            clientUuid: $clientUuid,
            syncedFromOffline: $syncedFromOffline,
            soldAt: $soldAt,
            ip: $ip,
        );

        return DB::transaction(fn (): Sale => $this->persist($draft));
    }

    private function persist(SaleDraft $draft): Sale
    {
        $existing = $this->findIdempotentSale($draft);
        if ($existing !== null) {
            return $existing;
        }

        [$lockedStore, $lockedRegister] = $this->lockStoreAndActiveRegister($draft->store);
        $resolved = $this->itemResolver->resolve($lockedStore, $draft->items, $draft->syncedFromOffline);
        if ($draft->discountCents > $resolved->subtotalCents) {
            throw new DomainException('O desconto não pode ser maior que o subtotal da venda.');
        }

        $totalCents = $resolved->subtotalCents - $draft->discountCents;
        $summary = $this->paymentValidator->summarize($draft->payments, $totalCents);

        $sale = $this->createSaleRecord($draft, $lockedStore, $lockedRegister, $resolved, $totalCents, $summary);
        $this->persistItems($sale, $resolved->items, $draft->operator, $draft->syncedFromOffline);
        $this->persistPayments($sale, $draft->payments);
        $this->finishCreatedSale($sale, $draft);

        return $sale;
    }

    private function findIdempotentSale(SaleDraft $draft): ?Sale
    {
        if ($draft->clientUuid === null || $draft->clientUuid === '') {
            return null;
        }

        return Sale::query()
            ->where('store_id', $draft->store->id)
            ->where('client_uuid', $draft->clientUuid)
            ->with(['items', 'payments'])
            ->first();
    }

    /**
     * @return array{0: Store, 1: CashRegister}
     */
    private function lockStoreAndActiveRegister(Store $store): array
    {
        /** @var Store $lockedStore */
        $lockedStore = Store::query()->whereKey($store->id)->lockForUpdate()->firstOrFail();

        $register = $this->cashRegisters->activeForStore($lockedStore);
        if ($register === null) {
            throw new DomainException('Abra o caixa antes de registrar uma venda.');
        }

        /** @var CashRegister $lockedRegister */
        $lockedRegister = CashRegister::query()->whereKey($register->id)->lockForUpdate()->firstOrFail();
        if (! $lockedRegister->isOpen()) {
            throw new DomainException('O caixa foi fechado. Abra um novo turno para vender.');
        }

        return [$lockedStore, $lockedRegister];
    }

    private function createSaleRecord(
        SaleDraft $draft,
        Store $store,
        CashRegister $register,
        ResolvedSaleItems $resolved,
        int $totalCents,
        SalePaymentSummary $summary,
    ): Sale {
        $receiptNumber = $store->next_receipt_number;
        $store->increment('next_receipt_number');

        return Sale::create([
            'store_id' => $store->id,
            'cash_register_id' => $register->id,
            'user_id' => $draft->operator->id,
            'receipt_number' => $receiptNumber,
            'public_token' => Str::random(40),
            'client_uuid' => $draft->clientUuid ?: (string) Str::uuid(),
            'status' => Sale::STATUS_COMPLETED,
            'subtotal_cents' => $resolved->subtotalCents,
            'discount_cents' => $draft->discountCents,
            'total_cents' => $totalCents,
            'paid_cents' => $summary->paidCents,
            'change_cents' => $summary->changeCents,
            'customer_name' => $draft->customerName ? trim($draft->customerName) : null,
            'notes' => $draft->notes ? trim($draft->notes) : null,
            'synced_from_offline' => $draft->syncedFromOffline,
            'stock_conflict' => $resolved->stockConflict,
            'sold_at' => $draft->soldAt ?? now(),
        ]);
    }

    /**
     * @param  array<int, array{product:Product, qty:int, unit_price_cents:int, total_cents:int}>  $items
     */
    private function persistItems(Sale $sale, array $items, User $operator, bool $syncedFromOffline): void
    {
        foreach ($items as $resolved) {
            /** @var Product $product */
            $product = $resolved['product'];

            SaleItem::create([
                'sale_id' => $sale->id,
                'product_id' => $product->id,
                'product_name' => $product->name,
                'product_variant' => $product->variant,
                'unit_price_cents' => $resolved['unit_price_cents'],
                'qty' => $resolved['qty'],
                'total_cents' => $resolved['total_cents'],
            ]);

            if ($product->track_stock) {
                $this->stock->adjust(
                    $product,
                    $operator,
                    'sale',
                    $resolved['qty'],
                    "Venda {$sale->formattedCode()}",
                    $sale,
                    allowNegative: $syncedFromOffline,
                );
            }
        }
    }

    /**
     * @param  array<int, array{method:string, amount_cents:int, provider?:string, provider_ref?:string}>  $payments
     */
    private function persistPayments(Sale $sale, array $payments): void
    {
        foreach ($payments as $payment) {
            SalePayment::create([
                'sale_id' => $sale->id,
                'method' => $payment['method'],
                'amount_cents' => (int) $payment['amount_cents'],
                'provider' => $payment['provider'] ?? 'manual',
                'provider_ref' => $payment['provider_ref'] ?? null,
            ]);
        }
    }

    private function finishCreatedSale(Sale $sale, SaleDraft $draft): void
    {
        $this->audit->log(
            $draft->store,
            $draft->operator,
            'sale.created',
            'sale',
            $sale->id,
            ['receipt_number' => $sale->receipt_number, 'total_cents' => $sale->total_cents, 'offline' => $draft->syncedFromOffline],
            $draft->ip,
        );

        $sale->load(['items', 'payments', 'operator']);
        SaleCreated::dispatch($sale);
    }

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

    public function recordReprint(Sale $sale, User $user, ?string $ip = null): Sale
    {
        $sale->increment('reprint_count');
        $this->audit->log(
            $sale->store_id,
            $user,
            'sale.reprinted',
            'sale',
            $sale->id,
            ['receipt_number' => $sale->receipt_number, 'reprint_count' => $sale->reprint_count],
            $ip,
        );

        return $sale->fresh();
    }
}
