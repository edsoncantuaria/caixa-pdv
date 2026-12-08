<?php

namespace App\Domain\Cash;

use App\Models\CashMovement;
use App\Models\CashRegister;
use App\Models\Sale;
use App\Models\SalePayment;

class CashSummaryCalculator
{
    /**
     * Relatório X (parcial) ou base do fechamento Z.
     *
     * Conta apenas o valor efetivamente recebido no turno (vendas quitadas,
     * entradas de vendas parciais e baixas de parcelas feitas neste turno).
     *
     * @return array<string, mixed>
     */
    public function summarize(CashRegister $register): array
    {
        $activeSales = $register->sales()
            ->whereIn('status', [Sale::STATUS_COMPLETED, Sale::STATUS_PARTIAL])
            ->with('payments')
            ->get();

        $cancelledCount = $register->sales()
            ->where('status', Sale::STATUS_CANCELLED)
            ->count();

        $grossSalesCents = 0;
        $discountsCents = 0;
        $changeCents = 0;

        foreach ($activeSales as $sale) {
            $grossSalesCents += $sale->total_cents;
            $discountsCents += $sale->discount_cents;
            $changeCents += $sale->change_cents;
        }

        $partialSales = $activeSales->filter(fn (Sale $sale) => $sale->isPartial())->values();

        $payments = SalePayment::query()
            ->whereHas('sale', fn ($q) => $q->where('status', '!=', Sale::STATUS_CANCELLED))
            ->where(function ($q) use ($register) {
                $q->where('cash_register_id', $register->id)
                    ->orWhere(function ($legacy) use ($register) {
                        $legacy->whereNull('cash_register_id')
                            ->whereHas('sale', fn ($qs) => $qs->where('cash_register_id', $register->id));
                    });
            })
            ->with('sale')
            ->get();

        $byMethod = array_fill_keys(array_keys(SalePayment::METHODS), 0);
        $installmentReceiptsCents = 0;
        $changeDeductedBySale = [];

        foreach ($payments as $payment) {
            $net = $payment->amount_cents;

            if ($payment->sale_installment_id !== null) {
                $installmentReceiptsCents += $net;
            } elseif ($payment->method === SalePayment::METHOD_CASH && $payment->sale !== null && $payment->sale->change_cents > 0) {
                $alreadyDeducted = $changeDeductedBySale[$payment->sale_id] ?? 0;
                $remainingChange = max(0, $payment->sale->change_cents - $alreadyDeducted);
                $deduct = min($net, $remainingChange);
                $net -= $deduct;
                $changeDeductedBySale[$payment->sale_id] = $alreadyDeducted + $deduct;
            }

            $byMethod[$payment->method] = ($byMethod[$payment->method] ?? 0) + $net;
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
            'sales_count' => $activeSales->count(),
            'partial_sales_count' => $partialSales->count(),
            'partial_balance_cents' => (int) $partialSales->sum('balance_cents'),
            'partial_sales' => $partialSales,
            'cancelled_count' => $cancelledCount,
            'gross_sales_cents' => $grossSalesCents,
            'received_total_cents' => array_sum($byMethod),
            'installment_receipts_cents' => $installmentReceiptsCents,
            'discounts_cents' => $discountsCents,
            'change_cents' => $changeCents,
            'supplies_cents' => $suppliesCents,
            'withdrawals_cents' => $withdrawalsCents,
            'sales_by_method' => $byMethod,
            'expected_cash_cents' => $expectedCashCents,
            'expected_by_method' => $expectedByMethod,
        ];
    }
}
