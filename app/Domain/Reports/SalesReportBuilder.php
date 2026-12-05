<?php

namespace App\Domain\Reports;

use App\Models\CashRegister;
use App\Models\Product;
use App\Models\Sale;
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
        $completed = $this->completedSales($store, $from, $to);
        $salesCount = $completed->count();
        $revenueCents = (int) $completed->sum('total_cents');
        $yearRevenueCents = $this->yearRevenueCents($store);

        return [
            'daily' => $this->dailySeries($completed, $from, $to),
            'revenue_cents' => $revenueCents,
            'sales_count' => $salesCount,
            'cancelled_count' => $this->cancelledCount($store, $from, $to),
            'avg_ticket_cents' => $salesCount > 0 ? (int) round($revenueCents / $salesCount) : 0,
            'by_method' => $this->byPaymentMethod($completed),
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
    private function completedSales(Store $store, Carbon $from, Carbon $to): Collection
    {
        return $store->sales()
            ->where('status', Sale::STATUS_COMPLETED)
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
     * @param  Collection<int, Sale>  $completed
     * @return array<string, int>
     */
    private function byPaymentMethod(Collection $completed): array
    {
        $byMethod = array_fill_keys(array_keys(SalePayment::METHODS), 0);

        foreach ($completed as $sale) {
            foreach ($sale->payments as $payment) {
                $net = $payment->amount_cents;
                if ($payment->method === SalePayment::METHOD_CASH && $sale->change_cents > 0) {
                    $net = max(0, $net - $sale->change_cents);
                }
                $byMethod[$payment->method] = ($byMethod[$payment->method] ?? 0) + $net;
            }
        }

        return $byMethod;
    }

    /**
     * @return Collection<int, SaleItem>
     */
    private function topProducts(Store $store, Carbon $from, Carbon $to): Collection
    {
        return SaleItem::query()
            ->select('product_name', DB::raw('SUM(qty) as total_qty'), DB::raw('SUM(total_cents) as total_cents'))
            ->whereHas('sale', fn ($query) => $query->where('store_id', $store->id)
                ->where('status', Sale::STATUS_COMPLETED)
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
            ->where('status', Sale::STATUS_COMPLETED)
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
     * @param  Collection<int, Sale>  $completed
     * @return array<int, array{date:string, label:string, cents:int}>
     */
    private function dailySeries(Collection $completed, Carbon $from, Carbon $to): array
    {
        $timezone = config('pos.timezone');
        $perDay = $completed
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
