<?php

namespace App\Domain\Sales;

use App\Domain\Exceptions\DomainException;
use App\Models\SalePayment;

class SalePaymentValidator
{
    /**
     * @param  array<int, array{method:string, amount_cents:int}>  $payments
     */
    public function summarize(array $payments, int $totalCents): SalePaymentSummary
    {
        $paidCents = 0;
        $cashPaidCents = 0;

        foreach ($payments as $payment) {
            $method = (string) $payment['method'];
            $amount = (int) $payment['amount_cents'];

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

        return new SalePaymentSummary($paidCents, $changeCents);
    }
}
