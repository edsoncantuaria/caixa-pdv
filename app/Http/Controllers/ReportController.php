<?php

namespace App\Http\Controllers;

use App\Domain\Reports\SalesReportBuilder;
use App\Models\SalePayment;
use App\Models\User;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly SalesReportBuilder $reports,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('view-reports');
        /** @var User $user */
        $user = $request->user();

        [$from, $to] = $this->period($request);
        $report = $this->reports->build($user->store, $from, $to);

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
        [$from, $to] = $this->period($request);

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
            fputcsv($out, ['Recibo', 'DataHora', 'Status', 'Operador', 'Cliente', 'Subtotal', 'Desconto', 'Total', 'Recebido', 'Resto', 'Perda', 'Formas'], ';');
            foreach ($sales as $s) {
                $methods = $s->payments->map(fn ($p) => $p->displayLabel())->implode(' + ');
                fputcsv($out, [
                    $s->formattedCode(),
                    Carbon::parse($s->sold_at)->timezone((string) config('pos.timezone'))->format('d/m/Y H:i'),
                    $s->statusLabel(),
                    $s->operator->name ?? '-',
                    $s->customer_name ?? '',
                    number_format($s->subtotal_cents / 100, 2, ',', ''),
                    number_format($s->discount_cents / 100, 2, ',', ''),
                    number_format($s->total_cents / 100, 2, ',', ''),
                    number_format($s->netPaidCents() / 100, 2, ',', ''),
                    number_format($s->balance_cents / 100, 2, ',', ''),
                    number_format($s->written_off_cents / 100, 2, ',', ''),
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
        [$from, $to] = $this->period($request);
        $report = $this->reports->build($user->store, $from, $to);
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
     * @return array{0: Carbon, 1: Carbon}
     */
    private function period(Request $request): array
    {
        $from = $request->query('de')
            ? Carbon::parse((string) $request->query('de'))->startOfDay()
            : now()->startOfMonth();
        $to = $request->query('ate')
            ? Carbon::parse((string) $request->query('ate'))->endOfDay()
            : now()->endOfDay();

        return [$from, $to];
    }
}
