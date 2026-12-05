<?php

namespace App\Domain\Cash;

use App\Domain\Audit\AuditService;
use App\Domain\Exceptions\DomainException;
use App\Events\CashRegisterClosed;
use App\Models\CashMovement;
use App\Models\CashRegister;
use App\Models\SalePayment;
use App\Models\Store;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CashRegisterService
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly CashSummaryCalculator $summaries,
        private readonly CashCloseCounter $closeCounter,
    ) {}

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
            $lockedStore = $this->lockStore($store);
            $this->guardNoOpenRegister($lockedStore);

            $register = $this->createRegister($lockedStore, $user, $openingFloatCents, $notes);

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
        $this->guardMovementInput($type, $amountCents);

        return DB::transaction(function () use ($register, $user, $type, $amountCents, $reason, $destinationOrOrigin, $ip) {
            $locked = $this->lockOpenRegister($register, 'Este caixa já está fechado e não aceita movimentações.');
            $this->guardWithdrawal($locked, $user, $type, $amountCents);

            $movement = $this->createMovement($locked, $user, $type, $amountCents, $reason, $destinationOrOrigin);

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
        return $this->summaries->summarize($register);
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
            $locked = $this->lockOpenRegister($register, 'Este caixa já foi fechado.');
            $summary = $this->summarize($locked);
            $count = $this->closeCounter->count($summary['expected_by_method'], $countedByMethod);

            $this->guardDifferenceReason($count, $differenceReason);

            $locked->update([
                'status' => CashRegister::STATUS_CLOSED,
                'closed_by' => $user->id,
                'expected_cash_cents' => $summary['expected_cash_cents'],
                'counted_cash_cents' => $count->countedByMethod[SalePayment::METHOD_CASH],
                'expected_by_method' => $summary['expected_by_method'],
                'counted_by_method' => $count->countedByMethod,
                'difference_cents' => $count->differenceCents(),
                'difference_reason' => $differenceReason ? trim($differenceReason) : null,
                'notes' => $notes ? trim($notes) : $locked->notes,
                'closed_at' => now(),
            ]);

            $this->auditClose($locked, $user, $summary, $count, $ip);

            CashRegisterClosed::dispatch($locked->fresh());

            return $locked->fresh();
        });
    }

    private function lockStore(Store $store): Store
    {
        /** @var Store $locked */
        $locked = Store::query()->whereKey($store->id)->lockForUpdate()->firstOrFail();

        return $locked;
    }

    private function guardNoOpenRegister(Store $store): void
    {
        $existing = CashRegister::query()
            ->where('store_id', $store->id)
            ->where('status', CashRegister::STATUS_OPEN)
            ->first();

        if ($existing !== null) {
            throw new DomainException("Já existe um caixa aberto (Turno #{$existing->code}). Feche-o antes de abrir outro.");
        }
    }

    private function createRegister(Store $store, User $user, int $openingFloatCents, ?string $notes): CashRegister
    {
        $nextCode = ((int) CashRegister::query()->where('store_id', $store->id)->max('code')) + 1;

        return CashRegister::create([
            'store_id' => $store->id,
            'code' => $nextCode,
            'opened_by' => $user->id,
            'status' => CashRegister::STATUS_OPEN,
            'opening_float_cents' => $openingFloatCents,
            'notes' => $notes,
            'blind_close' => $store->blind_close_enabled,
            'opened_at' => now(),
        ]);
    }

    private function guardMovementInput(string $type, int $amountCents): void
    {
        if (! in_array($type, [CashMovement::TYPE_WITHDRAWAL, CashMovement::TYPE_SUPPLY], true)) {
            throw new DomainException('Tipo de movimentação de caixa inválido.');
        }
        if ($amountCents <= 0) {
            throw new DomainException('Informe um valor maior que zero.');
        }
    }

    private function lockOpenRegister(CashRegister $register, string $closedMessage): CashRegister
    {
        /** @var CashRegister $locked */
        $locked = CashRegister::query()->whereKey($register->id)->lockForUpdate()->firstOrFail();

        if (! $locked->isOpen()) {
            throw new DomainException($closedMessage);
        }

        return $locked;
    }

    private function guardWithdrawal(CashRegister $register, User $user, string $type, int $amountCents): void
    {
        if ($type !== CashMovement::TYPE_WITHDRAWAL) {
            return;
        }

        if (! $user->isManagerOrAbove() && $amountCents > $register->store->cashier_withdrawal_limit_cents) {
            throw new DomainException('Valor acima do limite de sangria para operador de caixa. Peça autorização ao gerente ou dono.');
        }

        $summary = $this->summarize($register);
        if ($amountCents > $summary['expected_cash_cents']) {
            throw new DomainException('Saldo em dinheiro insuficiente na gaveta para realizar esta sangria.');
        }
    }

    private function createMovement(
        CashRegister $register,
        User $user,
        string $type,
        int $amountCents,
        string $reason,
        ?string $destinationOrOrigin,
    ): CashMovement {
        return CashMovement::create([
            'store_id' => $register->store_id,
            'cash_register_id' => $register->id,
            'user_id' => $user->id,
            'type' => $type,
            'amount_cents' => $amountCents,
            'reason' => trim($reason),
            'destination_or_origin' => $destinationOrOrigin ? trim($destinationOrOrigin) : null,
            'created_at' => now(),
        ]);
    }

    private function guardDifferenceReason(CashCloseCount $count, ?string $differenceReason): void
    {
        if ($count->differenceCents() !== 0 && trim((string) $differenceReason) === '') {
            throw new DomainException('Há diferença no fechamento. Informe uma justificativa para concluir.');
        }
    }

    /**
     * @param  array<string, mixed>  $summary
     */
    private function auditClose(CashRegister $register, User $user, array $summary, CashCloseCount $count, ?string $ip): void
    {
        $this->audit->log(
            $register->store_id,
            $user,
            'cash.closed',
            'cash_register',
            $register->id,
            [
                'code' => $register->code,
                'expected_cash_cents' => $summary['expected_cash_cents'],
                'counted_cash_cents' => $count->countedByMethod[SalePayment::METHOD_CASH],
                'difference_cents' => $count->differenceCents(),
                'difference_reason' => $register->difference_reason,
            ],
            $ip,
        );
    }
}
