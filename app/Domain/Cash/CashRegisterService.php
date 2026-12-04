<?php

namespace App\Domain\Cash;

use App\Domain\Audit\AuditService;
use App\Domain\Exceptions\DomainException;
use App\Events\CashRegisterClosed;
use App\Models\CashMovement;
use App\Models\CashRegister;
use App\Models\Sale;
use App\Models\SalePayment;
use App\Models\Store;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CashRegisterService
{
    public function __construct(private readonly AuditService $audit) {}

    public function activeForStore(Store|int $store): ?CashRegister
    {
        $storeId = $store instanceof Store ? $store->id : $store;

        return CashRegister::query()
            ->where('store_id', $storeId)
            ->where('status', CashRegister::STATUS_OPEN)
            ->latest('opened_at')
            ->first();
    }

    public function open(Store $store, User $user, int $openingFloatCents, ?string $notes = null, ?string $ip = null): CashRegister
    {
        if ($openingFloatCents < 0) {
            throw new DomainException('O fundo de troco não pode ser negativo.');
        }

        return DB::transaction(function () use ($store, $user, $openingFloatCents, $notes, $ip) {
            $lockedStore = Store::query()->whereKey($store->id)->lockForUpdate()->firstOrFail();

            $existing = CashRegister::query()
                ->where('store_id', $lockedStore->id)
                ->where('status', CashRegister::STATUS_OPEN)
                ->first();

            if ($existing !== null) {
                throw new DomainException("Já existe um caixa aberto (Turno #{$existing->code}). Feche-o antes de abrir outro.");
            }

            $nextCode = ((int) CashRegister::query()->where('store_id', $lockedStore->id)->max('code')) + 1;

            $register = CashRegister::create([
                'store_id' => $lockedStore->id,
                'code' => $nextCode,
                'opened_by' => $user->id,
                'status' => CashRegister::STATUS_OPEN,
                'opening_float_cents' => $openingFloatCents,
                'notes' => $notes,
                'blind_close' => $lockedStore->blind_close_enabled,
                'opened_at' => now(),
            ]);

            $this->audit->log(
                $lockedStore,
                $user,
                'cash.opened',
                'cash_register',
                $register->id,
                ['code' => $register->code, 'opening_float_cents' => $openingFloatCents],
                $ip,
            );

            return $register;
        });
    }

    public function recordMovement(
        CashRegister $register,
        User $user,
        string $type,
        int $amountCents,
        string $reason,
        ?string $destinationOrOrigin = null,
        ?string $ip = null,
    ): CashMovement {
        if (! in_array($type, [CashMovement::TYPE_WITHDRAWAL, CashMovement::TYPE_SUPPLY], true)) {
            throw new DomainException('Tipo de movimentação de caixa inválido.');
        }
        if ($amountCents <= 0) {
            throw new DomainException('Informe um valor maior que zero.');
        }

        return DB::transaction(function () use ($register, $user, $type, $amountCents, $reason, $destinationOrOrigin, $ip) {
            /** @var CashRegister $locked */
            $locked = CashRegister::query()->whereKey($register->id)->lockForUpdate()->firstOrFail();
            if (! $locked->isOpen()) {
                throw new DomainException('Este caixa já está fechado e não aceita movimentações.');
            }

            $store = $locked->store;
            if ($type === CashMovement::TYPE_WITHDRAWAL && ! $user->isManagerOrAbove()) {
                if ($amountCents > $store->cashier_withdrawal_limit_cents) {
                    throw new DomainException('Valor acima do limite de sangria para operador de caixa. Peça autorização ao gerente ou dono.');
                }
            }

            $summary = $this->summarize($locked);
            if ($type === CashMovement::TYPE_WITHDRAWAL && $amountCents > $summary['expected_cash_cents']) {
                throw new DomainException('Saldo em dinheiro insuficiente na gaveta para realizar esta sangria.');
            }

            $movement = CashMovement::create([
                'store_id' => $locked->store_id,
                'cash_register_id' => $locked->id,
                'user_id' => $user->id,
                'type' => $type,
                'amount_cents' => $amountCents,
                'reason' => trim($reason),
                'destination_or_origin' => $destinationOrOrigin ? trim($destinationOrOrigin) : null,
                'created_at' => now(),
            ]);

            $this->audit->log(
                $locked->store_id,
                $user,
                $type === CashMovement::TYPE_WITHDRAWAL ? 'cash.withdrawal' : 'cash.supply',
                'cash_movement',
                $movement->id,
                ['cash_register_id' => $locked->id, 'amount_cents' => $amountCents, 'reason' => $movement->reason],
                $ip,
            );

            return $movement;
        });
    }

    /**
     * Relatório X (parcial) ou base do fechamento Z.
     *
     * @return array<string, mixed>
     */
    public function summarize(CashRegister $register): array
    {
        $completedSales = $register->sales()
            ->where('status', Sale::STATUS_COMPLETED)
            ->with('payments')
            ->get();

        $cancelledCount = $register->sales()
            ->where('status', Sale::STATUS_CANCELLED)
            ->count();

        $byMethod = array_fill_keys(array_keys(SalePayment::METHODS), 0);
        $grossSalesCents = 0;
        $discountsCents = 0;
        $changeCents = 0;

        foreach ($completedSales as $sale) {
            $grossSalesCents += $sale->total_cents;
            $discountsCents += $sale->discount_cents;
            $changeCents += $sale->change_cents;

            foreach ($sale->payments as $payment) {
                $net = $payment->amount_cents;
                if ($payment->method === SalePayment::METHOD_CASH && $sale->change_cents > 0) {
                    $net = max(0, $net - $sale->change_cents);
                }
                $byMethod[$payment->method] = ($byMethod[$payment->method] ?? 0) + $net;
            }
        }

        $suppliesCents = (int) $register->movements()
            ->where('type', CashMovement::TYPE_SUPPLY)
            ->sum('amount_cents');

        $withdrawalsCents = (int) $register->movements()
            ->where('type', CashMovement::TYPE_WITHDRAWAL)
            ->sum('amount_cents');

        $expectedCashCents = $register->opening_float_cents
            + ($byMethod[SalePayment::METHOD_CASH] ?? 0)
            + $suppliesCents
            - $withdrawalsCents;

        $expectedByMethod = $byMethod;
        $expectedByMethod[SalePayment::METHOD_CASH] = $expectedCashCents;

        return [
            'opening_float_cents' => $register->opening_float_cents,
            'sales_count' => $completedSales->count(),
            'cancelled_count' => $cancelledCount,
            'gross_sales_cents' => $grossSalesCents,
            'discounts_cents' => $discountsCents,
            'change_cents' => $changeCents,
            'supplies_cents' => $suppliesCents,
            'withdrawals_cents' => $withdrawalsCents,
            'sales_by_method' => $byMethod,
            'expected_cash_cents' => $expectedCashCents,
            'expected_by_method' => $expectedByMethod,
        ];
    }

    /**
     * @param  array<string, int>  $countedByMethod
     */
    public function close(
        CashRegister $register,
        User $user,
        array $countedByMethod,
        ?string $differenceReason = null,
        ?string $notes = null,
        ?string $ip = null,
    ): CashRegister {
        return DB::transaction(function () use ($register, $user, $countedByMethod, $differenceReason, $notes, $ip) {
            /** @var CashRegister $locked */
            $locked = CashRegister::query()->whereKey($register->id)->lockForUpdate()->firstOrFail();
            if (! $locked->isOpen()) {
                throw new DomainException('Este caixa já foi fechado.');
            }

            $summary = $this->summarize($locked);
            $expectedByMethod = $summary['expected_by_method'];

            $normalizedCounted = [];
            $totalExpected = 0;
            $totalCounted = 0;

            foreach (array_keys(SalePayment::METHODS) as $method) {
                $exp = (int) ($expectedByMethod[$method] ?? 0);
                $cnt = (int) ($countedByMethod[$method] ?? $exp);
                if ($cnt < 0) {
                    throw new DomainException('O valor contado não pode ser negativo.');
                }
                $normalizedCounted[$method] = $cnt;
                $totalExpected += $exp;
                $totalCounted += $cnt;
            }

            $differenceCents = $totalCounted - $totalExpected;
            if ($differenceCents !== 0 && trim((string) $differenceReason) === '') {
                throw new DomainException('Há diferença no fechamento. Informe uma justificativa para concluir.');
            }

            $locked->update([
                'status' => CashRegister::STATUS_CLOSED,
                'closed_by' => $user->id,
                'expected_cash_cents' => $summary['expected_cash_cents'],
                'counted_cash_cents' => $normalizedCounted[SalePayment::METHOD_CASH],
                'expected_by_method' => $expectedByMethod,
                'counted_by_method' => $normalizedCounted,
                'difference_cents' => $differenceCents,
                'difference_reason' => $differenceReason ? trim($differenceReason) : null,
                'notes' => $notes ? trim($notes) : $locked->notes,
                'closed_at' => now(),
            ]);

            $this->audit->log(
                $locked->store_id,
                $user,
                'cash.closed',
                'cash_register',
                $locked->id,
                [
                    'code' => $locked->code,
                    'expected_cash_cents' => $summary['expected_cash_cents'],
                    'counted_cash_cents' => $normalizedCounted[SalePayment::METHOD_CASH],
                    'difference_cents' => $differenceCents,
                    'difference_reason' => $locked->difference_reason,
                ],
                $ip,
            );

            CashRegisterClosed::dispatch($locked->fresh());

            return $locked->fresh();
        });
    }
}
