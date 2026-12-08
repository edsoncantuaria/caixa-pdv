<?php

namespace App\Domain\Sales;

use App\Domain\Audit\AuditService;
use App\Domain\Cash\CashRegisterService;
use App\Domain\Exceptions\DomainException;
use App\Domain\Stock\StockService;
use App\Events\SaleCreated;
use App\Models\CashRegister;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleInstallment;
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
        private readonly SaleCancellationService $cancellations,
    ) {}

    /**
     * @param  array<int, array{product_id:int, qty:int, unit_price_cents?:int}>  $items
     * @param  array<int, array{method:string, amount_cents:int, installments?:int, provider?:string, provider_ref?:string}>  $payments
     * @param  array<int, array{amount_cents:int, due_date:string}>  $receivables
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
        array $receivables = [],
    ): Sale {
        if ($items === []) {
            throw new DomainException('Adicione ao menos um item para concluir a venda.');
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
            receivables: $receivables,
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
        $summary = $this->paymentValidator->summarize(
            $draft->payments,
            $totalCents,
            $draft->receivables,
            $draft->customerName,
        );

        $sale = $this->createSaleRecord($draft, $lockedStore, $lockedRegister, $resolved, $totalCents, $summary);
        $this->persistItems($sale, $resolved->items, $draft->operator, $draft->syncedFromOffline);
        $this->persistPayments($sale, $summary->normalizedPayments, $lockedRegister);
        $this->createInstallments($sale, $summary->normalizedReceivables, SaleInstallment::KIND_RECEIVABLE, SaleInstallment::STATUS_PENDING);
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
            'status' => $summary->status,
            'subtotal_cents' => $resolved->subtotalCents,
            'discount_cents' => $draft->discountCents,
            'total_cents' => $totalCents,
            'paid_cents' => $summary->paidCents,
            'balance_cents' => $summary->balanceCents,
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
     * @param  array<int, array{method:string, amount_cents:int, installments:int, provider:string, provider_ref:?string}>  $payments
     */
    private function persistPayments(Sale $sale, array $payments, CashRegister $register): void
    {
        $soldAt = Carbon::parse($sale->sold_at);

        foreach ($payments as $payment) {
            $record = SalePayment::create([
                'sale_id' => $sale->id,
                'cash_register_id' => $register->id,
                'method' => $payment['method'],
                'amount_cents' => $payment['amount_cents'],
                'installments' => $payment['installments'],
                'provider' => $payment['provider'],
                'provider_ref' => $payment['provider_ref'],
                'paid_at' => $soldAt,
            ]);

            if ($payment['method'] === SalePayment::METHOD_CREDIT && $payment['installments'] > 1) {
                $schedule = InstallmentPlan::buildSchedule(
                    $payment['amount_cents'],
                    $payment['installments'],
                    $soldAt->copy()->addDays(30),
                );
                $this->createInstallments($sale, $schedule, SaleInstallment::KIND_CREDIT_CARD, SaleInstallment::STATUS_SCHEDULED, $record->id);
            }
        }
    }

    /**
     * @param  array<int, array{number:int, total_installments:int, amount_cents:int, due_date:string}>  $entries
     */
    private function createInstallments(Sale $sale, array $entries, string $kind, string $status, ?int $paymentId = null): void
    {
        foreach ($entries as $entry) {
            SaleInstallment::create([
                'store_id' => $sale->store_id,
                'sale_id' => $sale->id,
                'sale_payment_id' => $paymentId,
                'kind' => $kind,
                'number' => $entry['number'],
                'total_installments' => $entry['total_installments'],
                'amount_cents' => $entry['amount_cents'],
                'due_date' => $entry['due_date'],
                'status' => $status,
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

        $sale->load(['items', 'payments', 'installments', 'operator']);
        SaleCreated::dispatch($sale);
    }

    public function cancel(Sale $sale, User $user, string $reason, ?string $ip = null): Sale
    {
        return $this->cancellations->cancel($sale, $user, $reason, $ip);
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
