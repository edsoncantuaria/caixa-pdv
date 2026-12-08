<?php

namespace App\Domain\Sales;

use App\Domain\Audit\AuditService;
use App\Domain\Cash\CashRegisterService;
use App\Domain\Exceptions\DomainException;
use App\Models\CashRegister;
use App\Models\Sale;
use App\Models\SaleInstallment;
use App\Models\SalePayment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class InstallmentService
{
    public function __construct(
        private readonly CashRegisterService $cashRegisters,
        private readonly AuditService $audit,
    ) {}

    /**
     * Registra o recebimento (baixa) de uma parcela a receber no caixa atualmente aberto.
     */
    public function settle(
        SaleInstallment $installment,
        User $operator,
        string $method,
        int $creditInstallments = 1,
        ?string $notes = null,
        ?string $ip = null,
    ): SaleInstallment {
        if (! array_key_exists($method, SalePayment::METHODS)) {
            throw new DomainException("Forma de pagamento inválida: {$method}.");
        }
        if ($method === SalePayment::METHOD_CREDIT) {
            if ($creditInstallments < InstallmentPlan::MIN_INSTALLMENTS || $creditInstallments > InstallmentPlan::MAX_INSTALLMENTS) {
                throw new DomainException('O parcelamento no cartão de crédito deve ficar entre 1x e 12x.');
            }
            if ($creditInstallments > 1) {
                InstallmentPlan::split($installment->amount_cents, $creditInstallments);
            }
        } else {
            $creditInstallments = 1;
        }

        return DB::transaction(function () use ($installment, $operator, $method, $creditInstallments, $notes, $ip): SaleInstallment {
            /** @var SaleInstallment $locked */
            $locked = SaleInstallment::query()
                ->whereKey($installment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->kind !== SaleInstallment::KIND_RECEIVABLE) {
                throw new DomainException('Somente parcelas a receber podem receber baixa manual.');
            }
            if ($locked->isPaid()) {
                throw new DomainException('Esta parcela já foi paga.');
            }
            if ($locked->isWrittenOff()) {
                throw new DomainException('Esta parcela foi baixada como perda.');
            }
            if ($locked->isCancelled()) {
                throw new DomainException('Esta parcela pertence a uma venda cancelada.');
            }

            /** @var Sale $sale */
            $sale = Sale::query()->whereKey($locked->sale_id)->lockForUpdate()->firstOrFail();
            if ($sale->isCancelled()) {
                throw new DomainException('Não é possível dar baixa em parcela de venda cancelada.');
            }

            $register = $this->cashRegisters->activeForStore($sale->store_id);
            if ($register === null) {
                throw new DomainException('Abra o caixa antes de registrar o recebimento de uma parcela.');
            }

            /** @var CashRegister $lockedRegister */
            $lockedRegister = CashRegister::query()->whereKey($register->id)->lockForUpdate()->firstOrFail();
            if (! $lockedRegister->isOpen()) {
                throw new DomainException('O caixa foi fechado. Abra um novo turno para receber a parcela.');
            }

            $paidAt = now();

            $payment = SalePayment::create([
                'sale_id' => $sale->id,
                'cash_register_id' => $lockedRegister->id,
                'sale_installment_id' => $locked->id,
                'method' => $method,
                'amount_cents' => $locked->amount_cents,
                'installments' => $creditInstallments,
                'provider' => 'manual',
                'paid_at' => $paidAt,
            ]);

            $locked->update([
                'sale_payment_id' => $payment->id,
                'status' => SaleInstallment::STATUS_PAID,
                'paid_at' => $paidAt,
                'paid_method' => $method,
                'paid_by' => $operator->id,
                'paid_cash_register_id' => $lockedRegister->id,
                'notes' => $notes ? trim($notes) : $locked->notes,
            ]);

            $newPaidCents = $sale->paid_cents + $locked->amount_cents;
            $newBalanceCents = max(0, $sale->balance_cents - $locked->amount_cents);
            $newStatus = $newBalanceCents === 0 ? Sale::STATUS_COMPLETED : Sale::STATUS_PARTIAL;

            $sale->update([
                'paid_cents' => $newPaidCents,
                'balance_cents' => $newBalanceCents,
                'status' => $newStatus,
            ]);

            $this->audit->log(
                $sale->store_id,
                $operator,
                'installment.settled',
                'sale_installment',
                $locked->id,
                [
                    'sale_id' => $sale->id,
                    'receipt_number' => $sale->receipt_number,
                    'installment' => $locked->label(),
                    'amount_cents' => $locked->amount_cents,
                    'method' => $method,
                    'cash_register_id' => $lockedRegister->id,
                    'sale_balance_after_cents' => $newBalanceCents,
                    'sale_status' => $newStatus,
                ],
                $ip,
            );

            return $locked->fresh(['sale', 'paidBy', 'paidCashRegister', 'salePayment']);
        });
    }
}
