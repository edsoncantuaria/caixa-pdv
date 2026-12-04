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

        return DB::transaction(function () use (
            $store,
            $operator,
            $items,
            $payments,
            $discountCents,
            $customerName,
            $notes,
            $clientUuid,
            $syncedFromOffline,
            $soldAt,
            $ip
        ) {
            // Idempotência: se o mesmo client_uuid já foi processado, devolve a venda existente
            if ($clientUuid !== null && $clientUuid !== '') {
                $existing = Sale::query()
                    ->where('store_id', $store->id)
                    ->where('client_uuid', $clientUuid)
                    ->with(['items', 'payments'])
                    ->first();

                if ($existing !== null) {
                    return $existing;
                }
            }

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

            $subtotalCents = 0;
            $resolvedItems = [];
            $stockConflict = false;

            foreach ($items as $line) {
                $qty = (int) $line['qty'];
                if ($qty <= 0) {
                    throw new DomainException('A quantidade de cada item deve ser maior que zero.');
                }

                $product = Product::query()
                    ->where('store_id', $lockedStore->id)
                    ->whereKey((int) $line['product_id'])
                    ->lockForUpdate()
                    ->first();

                if ($product === null) {
                    throw new DomainException('Um dos produtos informados não foi encontrado.');
                }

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

                $lineTotal = $unitPrice * $qty;
                $subtotalCents += $lineTotal;

                $resolvedItems[] = [
                    'product' => $product,
                    'qty' => $qty,
                    'unit_price_cents' => $unitPrice,
                    'total_cents' => $lineTotal,
                ];
            }

            if ($discountCents > $subtotalCents) {
                throw new DomainException('O desconto não pode ser maior que o subtotal da venda.');
            }

            $totalCents = $subtotalCents - $discountCents;
            $paidCents = 0;
            $cashPaidCents = 0;

            foreach ($payments as $p) {
                $method = (string) $p['method'];
                $amount = (int) $p['amount_cents'];
                if (! array_key_exists($method, SalePayment::METHODS)) {
                    throw new DomainException("Forma de pagamento inválida: {$method}.");
                }
                if ($amount <= 0) {
                    throw new DomainException('Todo pagamento informado deve ser maior que zero.');
                }
                $paidCents += $amount;
                if ($method === SalePayment::METHOD_CASH) {
                    $cashPaidCents += $amount;
                }
            }

            if ($paidCents < $totalCents) {
                throw new DomainException('O valor pago é menor que o total da venda.');
            }

            $changeCents = $paidCents - $totalCents;
            if ($changeCents > $cashPaidCents) {
                throw new DomainException('Troco só pode ser devolvido sobre a parcela paga em dinheiro.');
            }

            $receiptNumber = $lockedStore->next_receipt_number;
            $lockedStore->increment('next_receipt_number');

            $sale = Sale::create([
                'store_id' => $lockedStore->id,
                'cash_register_id' => $lockedRegister->id,
                'user_id' => $operator->id,
                'receipt_number' => $receiptNumber,
                'public_token' => Str::random(40),
                'client_uuid' => $clientUuid ?: (string) Str::uuid(),
                'status' => Sale::STATUS_COMPLETED,
                'subtotal_cents' => $subtotalCents,
                'discount_cents' => $discountCents,
                'total_cents' => $totalCents,
                'paid_cents' => $paidCents,
                'change_cents' => $changeCents,
                'customer_name' => $customerName ? trim($customerName) : null,
                'notes' => $notes ? trim($notes) : null,
                'synced_from_offline' => $syncedFromOffline,
                'stock_conflict' => $stockConflict,
                'sold_at' => $soldAt ?? now(),
            ]);

            foreach ($resolvedItems as $ri) {
                /** @var Product $product */
                $product = $ri['product'];

                SaleItem::create([
                    'sale_id' => $sale->id,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'product_variant' => $product->variant,
                    'unit_price_cents' => $ri['unit_price_cents'],
                    'qty' => $ri['qty'],
                    'total_cents' => $ri['total_cents'],
                ]);

                if ($product->track_stock) {
                    $this->stock->adjust(
                        $product,
                        $operator,
                        'sale',
                        $ri['qty'],
                        "Venda {$sale->formattedCode()}",
                        $sale,
                        allowNegative: $syncedFromOffline,
                    );
                }
            }

            foreach ($payments as $p) {
                SalePayment::create([
                    'sale_id' => $sale->id,
                    'method' => $p['method'],
                    'amount_cents' => (int) $p['amount_cents'],
                    'provider' => $p['provider'] ?? 'manual',
                    'provider_ref' => $p['provider_ref'] ?? null,
                ]);
            }

            $this->audit->log(
                $lockedStore,
                $operator,
                'sale.created',
                'sale',
                $sale->id,
                ['receipt_number' => $sale->receipt_number, 'total_cents' => $sale->total_cents, 'offline' => $syncedFromOffline],
                $ip,
            );

            $sale->load(['items', 'payments', 'operator']);
            SaleCreated::dispatch($sale);

            return $sale;
        });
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

            foreach ($locked->items as $item) {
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
                        "Estorno cancelamento {$locked->formattedCode()}",
                        $locked,
                    );
                }
            }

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
