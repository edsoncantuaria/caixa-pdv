<?php

namespace App\Domain\Sales;

use App\Domain\Exceptions\DomainException;
use App\Domain\Support\Money;
use App\Models\Sale;
use App\Models\SalePayment;
use Illuminate\Support\Carbon;

class SalePaymentValidator
{
    /**
     * @param  array<int, array{method:string, amount_cents:int, installments?:int, provider?:string, provider_ref?:string}>  $payments
     * @param  array<int, array{amount_cents:int, due_date:string}>  $receivables
     */
    public function summarize(
        array $payments,
        int $totalCents,
        array $receivables = [],
        ?string $customerName = null,
    ): SalePaymentSummary {
        $paidCents = 0;
        $cashPaidCents = 0;
        $normalizedPayments = [];

        foreach ($payments as $payment) {
            $method = (string) $payment['method'];
            $amount = (int) $payment['amount_cents'];
            $installments = (int) ($payment['installments'] ?? 1);

            if (! array_key_exists($method, SalePayment::METHODS)) {
                throw new DomainException("Forma de pagamento inválida: {$method}.");
            }
            if ($amount <= 0) {
                throw new DomainException('Todo pagamento informado deve ser maior que zero.');
            }
            if ($method === SalePayment::METHOD_CREDIT) {
                if ($installments < InstallmentPlan::MIN_INSTALLMENTS || $installments > InstallmentPlan::MAX_INSTALLMENTS) {
                    throw new DomainException('O parcelamento no cartão de crédito deve ficar entre 1x e 12x.');
                }
                if ($installments > 1) {
                    InstallmentPlan::split($amount, $installments);
                }
            } elseif ($installments !== 1) {
                throw new DomainException('Parcelamento só é permitido no cartão de crédito.');
            }

            $paidCents += $amount;
            if ($method === SalePayment::METHOD_CASH) {
                $cashPaidCents += $amount;
            }

            $normalizedPayments[] = [
                'method' => $method,
                'amount_cents' => $amount,
                'installments' => $installments,
                'provider' => (string) ($payment['provider'] ?? 'manual'),
                'provider_ref' => isset($payment['provider_ref']) ? (string) $payment['provider_ref'] : null,
            ];
        }

        if ($totalCents > 0 && $normalizedPayments === [] && $receivables === []) {
            throw new DomainException('Informe ao menos uma forma de pagamento ou parcela a receber.');
        }

        // Caso 1: venda quitada no ato (paid >= total)
        if ($paidCents >= $totalCents) {
            if ($receivables !== []) {
                throw new DomainException('Venda já está quitada; não informe parcelas a receber.');
            }

            $changeCents = $paidCents - $totalCents;
            if ($changeCents > $cashPaidCents) {
                throw new DomainException('Troco só pode ser devolvido sobre a parcela paga em dinheiro.');
            }

            return new SalePaymentSummary(
                paidCents: $paidCents,
                changeCents: $changeCents,
                balanceCents: 0,
                status: Sale::STATUS_COMPLETED,
                normalizedPayments: $normalizedPayments,
                normalizedReceivables: [],
            );
        }

        // Caso 2: venda parcial ou fiado (paid < total)
        $balanceCents = $totalCents - $paidCents;

        if ($receivables === []) {
            throw new DomainException(
                'O valor pago é menor que o total da venda. Informe as parcelas a receber para cobrir o saldo restante de '.Money::format($balanceCents).'.'
            );
        }

        if (trim((string) $customerName) === '') {
            throw new DomainException('Informe o nome do cliente para vendas com saldo a receber.');
        }

        if (count($receivables) > InstallmentPlan::MAX_INSTALLMENTS) {
            throw new DomainException('O saldo a receber pode ser dividido em no máximo 12 parcelas.');
        }

        $normalizedReceivables = $this->normalizeReceivables($receivables, $balanceCents);

        return new SalePaymentSummary(
            paidCents: $paidCents,
            changeCents: 0,
            balanceCents: $balanceCents,
            status: Sale::STATUS_PARTIAL,
            normalizedPayments: $normalizedPayments,
            normalizedReceivables: $normalizedReceivables,
        );
    }

    /**
     * @param  array<int, array{amount_cents?:int, due_date?:string}>  $receivables
     * @return array<int, array{number:int, total_installments:int, amount_cents:int, due_date:string}>
     */
    private function normalizeReceivables(array $receivables, int $expectedBalanceCents): array
    {
        $totalInstallments = count($receivables);
        $sum = 0;
        $normalized = [];

        foreach (array_values($receivables) as $index => $entry) {
            $amount = (int) ($entry['amount_cents'] ?? 0);
            if ($amount <= 0) {
                throw new DomainException('O valor de cada parcela a receber deve ser maior que zero.');
            }

            $rawDue = trim((string) ($entry['due_date'] ?? ''));
            if ($rawDue === '') {
                throw new DomainException('Informe a data de vencimento de todas as parcelas a receber.');
            }

            try {
                $dueDate = Carbon::parse($rawDue)->format('Y-m-d');
            } catch (\Throwable) {
                throw new DomainException('Data de vencimento inválida na parcela '.($index + 1).'.');
            }

            $sum += $amount;
            $normalized[] = [
                'number' => $index + 1,
                'total_installments' => $totalInstallments,
                'amount_cents' => $amount,
                'due_date' => $dueDate,
            ];
        }

        if ($sum !== $expectedBalanceCents) {
            throw new DomainException(
                'A soma das parcelas a receber ('.Money::format($sum).') deve ser igual ao saldo restante ('.Money::format($expectedBalanceCents).').'
            );
        }

        return $normalized;
    }
}
