<?php

namespace App\Domain\Reports;

use App\Models\CashRegister;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleInstallment;
use App\Models\SaleItem;
use App\Models\SalePayment;
use App\Models\Store;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SalesReportBuilder
{
    /**
     * @return array<string, mixed>
     */
    public function build(Store $store, Carbon $from, Carbon $to): array
    {
        $activeSales = $this->activeSales($store, $from, $to);
        $salesCount = $activeSales->count();
        $revenueCents = (int) $activeSales->sum('total_cents');
        $yearRevenueCents = $this->yearRevenueCents($store);
        $byMethod = $this->receivedByPaymentMethod($store, $from, $to);
        $receivedCents = array_sum($byMethod);
        $receivables = $this->receivablesSummary($store);

        return [
            'daily' => $this->dailySeries($activeSales, $from, $to),
            'revenue_cents' => $revenueCents,
            'received_cents' => $receivedCents,
            'written_off_cents' => (int) $store->sales()
                ->where('status', Sale::STATUS_WRITTEN_OFF)
                ->whereBetween('written_off_at', [$from, $to])
                ->sum('written_off_cents'),
            'receivable_open_cents' => $receivables['open_cents'],
            'receivable_overdue_cents' => $receivables['overdue_cents'],
            'receivable_open_count' => $receivables['open_count'],
            'sales_count' => $salesCount,
            'partial_sales_count' => $activeSales->where('status', Sale::STATUS_PARTIAL)->count(),
            'cancelled_count' => $this->cancelledCount($store, $from, $to),
            'avg_ticket_cents' => $salesCount > 0 ? (int) round($revenueCents / $salesCount) : 0,
            'by_method' => $byMethod,
            'top_products' => $this->topProducts($store, $from, $to),
            'cash_differences' => $this->cashDifferences($store, $from, $to),
            'low_stock' => $this->lowStock($store),
            'year_revenue_cents' => $yearRevenueCents,
            'mei_limit_cents' => $store->mei_annual_limit_cents,
            'mei_pct' => $this->meiPercentage($store, $yearRevenueCents),
        ];
    }

    /**
     * @return Collection<int, Sale>
     */
    private function activeSales(Store $store, Carbon $from, Carbon $to): Collection
    {
        return $store->sales()
            ->whereIn('status', Sale::SOLD_STATUSES)
            ->whereBetween('sold_at', [$from, $to])
            ->with('payments')
            ->get();
    }

    private function cancelledCount(Store $store, Carbon $from, Carbon $to): int
    {
        return $store->sales()
            ->where('status', Sale::STATUS_CANCELLED)
            ->whereBetween('sold_at', [$from, $to])
            ->count();
    }

    /**
     * @return array<string, int>
     */
    private function receivedByPaymentMethod(Store $store, Carbon $from, Carbon $to): array
    {
        $byMethod = array_fill_keys(array_keys(SalePayment::METHODS), 0);

        $payments = SalePayment::query()
            ->whereHas('sale', fn ($q) => $q->where('store_id', $store->id)
                ->whereIn('status', Sale::SOLD_STATUSES))
            ->where(function ($q) use ($from, $to) {
                $q->whereBetween('paid_at', [$from, $to])
                    ->orWhere(function ($legacy) use ($from, $to) {
                        $legacy->whereNull('paid_at')
                            ->whereHas('sale', fn ($qs) => $qs->whereBetween('sold_at', [$from, $to]));
                    });
            })
            ->with('sale')
            ->get();

        $changeDeductedBySale = [];

        foreach ($payments as $payment) {
            $net = $payment->amount_cents;

            if ($payment->sale_installment_id === null
                && $payment->method === SalePayment::METHOD_CASH
                && $payment->sale !== null
                && $payment->sale->change_cents > 0) {
                $alreadyDeducted = $changeDeductedBySale[$payment->sale_id] ?? 0;
                $remainingChange = max(0, $payment->sale->change_cents - $alreadyDeducted);
                $deduct = min($net, $remainingChange);
                $net -= $deduct;
                $changeDeductedBySale[$payment->sale_id] = $alreadyDeducted + $deduct;
            }

            $byMethod[$payment->method] = ($byMethod[$payment->method] ?? 0) + $net;
        }

        return $byMethod;
    }

    /**
     * @return array{open_cents:int, overdue_cents:int, open_count:int}
     */
    private function receivablesSummary(Store $store): array
    {
        $today = now((string) config('pos.timezone'))->startOfDay();

        $open = SaleInstallment::query()
            ->where('store_id', $store->id)
            ->where('kind', SaleInstallment::KIND_RECEIVABLE)
            ->where('status', SaleInstallment::STATUS_PENDING)
            ->get(['amount_cents', 'due_date']);

        $overdueCents = (int) $open
            ->filter(fn (SaleInstallment $inst) => $inst->isOverdue($today))
            ->sum('amount_cents');

        return [
            'open_cents' => (int) $open->sum('amount_cents'),
            'overdue_cents' => $overdueCents,
            'open_count' => $open->count(),
        ];
    }

    /**
     * @return Collection<int, SaleItem>
     */
    private function topProducts(Store $store, Carbon $from, Carbon $to): Collection
    {
        return SaleItem::query()
            ->select('product_name', DB::raw('SUM(qty) as total_qty'), DB::raw('SUM(total_cents) as total_cents'))
            ->whereHas('sale', fn ($query) => $query->where('store_id', $store->id)
                ->whereIn('status', Sale::SOLD_STATUSES)
                ->whereBetween('sold_at', [$from, $to]))
            ->groupBy('product_name')
            ->orderByDesc('total_cents')
            ->limit(10)
            ->get();
    }

    /**
     * @return Collection<int, CashRegister>
     */
    private function cashDifferences(Store $store, Carbon $from, Carbon $to): Collection
    {
        return $store->cashRegisters()
            ->where('status', CashRegister::STATUS_CLOSED)
            ->whereBetween('closed_at', [$from, $to])
            ->with('closedBy')
            ->latest('closed_at')
            ->get();
    }

    /**
     * @return Collection<int, Product>
     */
    private function lowStock(Store $store): Collection
    {
        return $store->products()
            ->where('track_stock', true)
            ->where('is_active', true)
            ->whereColumn('stock_qty', '<=', 'min_stock_qty')
            ->orderBy('stock_qty')
            ->get();
    }

    private function yearRevenueCents(Store $store): int
    {
        return (int) $store->sales()
            ->whereIn('status', Sale::SOLD_STATUSES)
            ->whereYear('sold_at', now()->year)
            ->sum('total_cents');
    }

    private function meiPercentage(Store $store, int $yearRevenueCents): float
    {
        if ($store->mei_annual_limit_cents <= 0) {
            return 0.0;
        }

        return round(($yearRevenueCents / $store->mei_annual_limit_cents) * 100, 1);
    }

    /**
     * @param  Collection<int, Sale>  $activeSales
     * @return array<int, array{date:string, label:string, cents:int}>
     */
    private function dailySeries(Collection $activeSales, Carbon $from, Carbon $to): array
    {
        $timezone = config('pos.timezone');
        $perDay = $activeSales
            ->groupBy(fn (Sale $sale) => Carbon::parse($sale->sold_at)->timezone($timezone)->format('Y-m-d'))
            ->map(fn (Collection $group) => (int) $group->sum('total_cents'));

        $daily = [];
        $cursor = Carbon::parse($from->format('Y-m-d'))->startOfDay();
        $end = Carbon::parse($to->format('Y-m-d'))->startOfDay();

        for ($i = 0; $i < 62 && $cursor->lte($end); $i++, $cursor->addDay()) {
            $daily[] = [
                'date' => $cursor->format('Y-m-d'),
                'label' => $cursor->format('d/m'),
                'cents' => $perDay[$cursor->format('Y-m-d')] ?? 0,
            ];
        }

        return $daily;
    }
}
