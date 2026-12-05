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
}
