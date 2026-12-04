<?php

namespace App\Http\Controllers;

use App\Models\CashRegister;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SalePayment;
use App\Models\Store;
use App\Models\User;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('view-reports');
        /** @var User $user */
        $user = $request->user();

        $from = $request->query('de') ? Carbon::parse((string) $request->query('de'))->startOfDay() : now()->startOfMonth();
        $to = $request->query('ate') ? Carbon::parse((string) $request->query('ate'))->endOfDay() : now()->endOfDay();

        $report = $this->buildReport($user->store, $from, $to);

        return view('reports.index', [
            'store' => $user->store,
            'from' => $from->format('Y-m-d'),
            'to' => $to->format('Y-m-d'),
            'report' => $report,
            'paymentMethods' => SalePayment::METHODS,
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        Gate::authorize('view-reports');
        /** @var User $user */
        $user = $request->user();
        $from = $request->query('de') ? Carbon::parse((string) $request->query('de'))->startOfDay() : now()->startOfMonth();
        $to = $request->query('ate') ? Carbon::parse((string) $request->query('ate'))->endOfDay() : now()->endOfDay();

        $sales = $user->store->sales()
            ->whereBetween('sold_at', [$from, $to])
            ->with(['operator', 'payments'])
            ->orderBy('sold_at')
            ->get();

        return response()->streamDownload(function () use ($sales) {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Recibo', 'DataHora', 'Status', 'Operador', 'Cliente', 'Subtotal', 'Desconto', 'Total', 'Formas'], ';');
            foreach ($sales as $s) {
                $methods = $s->payments->map(fn ($p) => $p->methodLabel())->implode(' + ');
                fputcsv($out, [
                    $s->formattedCode(),
                    Carbon::parse($s->sold_at)->timezone((string) config('pos.timezone'))->format('d/m/Y H:i'),
                    $s->status === Sale::STATUS_COMPLETED ? 'Concluida' : 'Cancelada',
                    $s->operator->name ?? '-',
                    $s->customer_name ?? '',
                    number_format($s->subtotal_cents / 100, 2, ',', ''),
                    number_format($s->discount_cents / 100, 2, ',', ''),
                    number_format($s->total_cents / 100, 2, ',', ''),
                    $methods,
                ], ';');
            }
            fclose($out);
        }, "relatorio-vendas-{$from->format('Ymd')}-{$to->format('Ymd')}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function exportPdf(Request $request): Response
    {
        Gate::authorize('view-reports');
        /** @var User $user */
        $user = $request->user();
        $from = $request->query('de') ? Carbon::parse((string) $request->query('de'))->startOfDay() : now()->startOfMonth();
        $to = $request->query('ate') ? Carbon::parse((string) $request->query('ate'))->endOfDay() : now()->endOfDay();

        $report = $this->buildReport($user->store, $from, $to);
        $html = view('pdf.report', [
            'store' => $user->store,
            'from' => $from,
            'to' => $to,
            'report' => $report,
            'paymentMethods' => SalePayment::METHODS,
        ])->render();

        $options = new Options;
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', false);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"relatorio-{$from->format('Ymd')}-{$to->format('Ymd')}.pdf\"",
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildReport(Store $store, Carbon $from, Carbon $to): array
    {
        $completed = $store->sales()
            ->where('status', Sale::STATUS_COMPLETED)
            ->whereBetween('sold_at', [$from, $to])
            ->with('payments')
            ->get();

        $cancelledCount = $store->sales()
            ->where('status', Sale::STATUS_CANCELLED)
            ->whereBetween('sold_at', [$from, $to])
            ->count();

        $revenueCents = (int) $completed->sum('total_cents');
        $salesCount = $completed->count();
        $avgTicketCents = $salesCount > 0 ? (int) round($revenueCents / $salesCount) : 0;

        $byMethod = array_fill_keys(array_keys(SalePayment::METHODS), 0);
        foreach ($completed as $sale) {
            foreach ($sale->payments as $p) {
                $net = $p->amount_cents;
                if ($p->method === SalePayment::METHOD_CASH && $sale->change_cents > 0) {
                    $net = max(0, $net - $sale->change_cents);
                }
                $byMethod[$p->method] = ($byMethod[$p->method] ?? 0) + $net;
            }
        }

        $topProducts = SaleItem::query()
            ->select('product_name', DB::raw('SUM(qty) as total_qty'), DB::raw('SUM(total_cents) as total_cents'))
            ->whereHas('sale', fn ($q) => $q->where('store_id', $store->id)
                ->where('status', Sale::STATUS_COMPLETED)
                ->whereBetween('sold_at', [$from, $to]))
            ->groupBy('product_name')
            ->orderByDesc('total_cents')
            ->limit(10)
            ->get();

        $cashDifferences = $store->cashRegisters()
            ->where('status', CashRegister::STATUS_CLOSED)
            ->whereBetween('closed_at', [$from, $to])
            ->with('closedBy')
            ->latest('closed_at')
            ->get();

        $lowStock = $store->products()
            ->where('track_stock', true)
            ->where('is_active', true)
            ->whereColumn('stock_qty', '<=', 'min_stock_qty')
            ->orderBy('stock_qty')
            ->get();

        $yearRevenueCents = (int) $store->sales()
            ->where('status', Sale::STATUS_COMPLETED)
            ->whereYear('sold_at', now()->year)
            ->sum('total_cents');

        $meiPct = $store->mei_annual_limit_cents > 0
            ? round(($yearRevenueCents / $store->mei_annual_limit_cents) * 100, 1)
            : 0.0;

        // Série diária (até 62 dias) no fuso da loja, para o gráfico de barras
        $tz = config('pos.timezone');
        $perDay = $completed->groupBy(fn ($sale) => Carbon::parse($sale->sold_at)->timezone($tz)->format('Y-m-d'))
            ->map(fn ($g) => (int) $g->sum('total_cents'));
        $daily = [];
        $cursor = Carbon::parse($from->format('Y-m-d'))->startOfDay();
        $end = Carbon::parse($to->format('Y-m-d'))->startOfDay();
        for ($i = 0; $i < 62 && $cursor->lte($end); $i++, $cursor->addDay()) {
            $daily[] = ['date' => $cursor->format('Y-m-d'), 'label' => $cursor->format('d/m'), 'cents' => $perDay[$cursor->format('Y-m-d')] ?? 0];
        }

        return [
            'daily' => $daily,
            'revenue_cents' => $revenueCents,
            'sales_count' => $salesCount,
            'cancelled_count' => $cancelledCount,
            'avg_ticket_cents' => $avgTicketCents,
            'by_method' => $byMethod,
            'top_products' => $topProducts,
            'cash_differences' => $cashDifferences,
            'low_stock' => $lowStock,
            'year_revenue_cents' => $yearRevenueCents,
            'mei_limit_cents' => $store->mei_annual_limit_cents,
            'mei_pct' => $meiPct,
        ];
    }
}
