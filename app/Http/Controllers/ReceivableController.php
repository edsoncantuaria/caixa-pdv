<?php

namespace App\Http\Controllers;

use App\Domain\Cash\CashRegisterService;
use App\Domain\Exceptions\DomainException;
use App\Domain\Sales\InstallmentService;
use App\Domain\Sales\SaleWriteOffService;
use App\Domain\Support\Money;
use App\Models\Sale;
use App\Models\SaleInstallment;
use App\Models\SalePayment;
use App\Models\User;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ReceivableController extends Controller
{
    public function __construct(
        private readonly InstallmentService $installments,
        private readonly CashRegisterService $cash,
        private readonly SaleWriteOffService $writeOffs,
    ) {}

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $store = $user->store;
        $today = now((string) config('pos.timezone'))->startOfDay();
        $filter = (string) $request->query('status', 'open');
        $search = trim((string) $request->query('q', ''));

        $baseQuery = SaleInstallment::query()
            ->where('store_id', $store->id)
            ->where('kind', SaleInstallment::KIND_RECEIVABLE)
            ->where('status', '!=', SaleInstallment::STATUS_CANCELLED)
            ->with(['sale.receivables', 'sale.cashRegister', 'paidBy']);

        if ($search !== '') {
            $digits = preg_replace('/\D/', '', $search);
            $baseQuery->whereHas('sale', function ($q) use ($search, $digits) {
                $q->where('customer_name', 'like', "%{$search}%");
                if ($digits !== '') {
                    $q->orWhere('receipt_number', (int) $digits);
                }
            });
        }

        match ($filter) {
            'overdue' => $baseQuery->where('status', SaleInstallment::STATUS_PENDING)
                ->whereDate('due_date', '<', $today->format('Y-m-d')),
            'upcoming' => $baseQuery->where('status', SaleInstallment::STATUS_PENDING)
                ->whereDate('due_date', '>=', $today->format('Y-m-d')),
            'paid' => $baseQuery->where('status', SaleInstallment::STATUS_PAID),
            'lost' => $baseQuery->where('status', SaleInstallment::STATUS_WRITTEN_OFF),
            'all' => null,
            default => $baseQuery->where('status', SaleInstallment::STATUS_PENDING),
        };

        $items = $baseQuery
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderBy('due_date')
            ->orderBy('id')
            ->paginate(25)
            ->withQueryString();

        $pendingAll = SaleInstallment::query()
            ->where('store_id', $store->id)
            ->where('kind', SaleInstallment::KIND_RECEIVABLE)
            ->where('status', SaleInstallment::STATUS_PENDING)
            ->get(['amount_cents', 'due_date']);

        $openCents = (int) $pendingAll->sum('amount_cents');
        $overdueCents = (int) $pendingAll->filter(fn (SaleInstallment $i) => $i->isOverdue($today))->sum('amount_cents');
        $overdueCount = $pendingAll->filter(fn (SaleInstallment $i) => $i->isOverdue($today))->count();

        return view('receivables.index', [
            'activeRegister' => $this->cash->activeForStore($store),
            'installments' => $items,
            'filter' => $filter,
            'search' => $search,
            'openCents' => $openCents,
            'openCount' => $pendingAll->count(),
            'overdueCents' => $overdueCents,
            'overdueCount' => $overdueCount,
            'settleMethods' => [
                SalePayment::METHOD_CASH => 'Dinheiro',
                SalePayment::METHOD_PIX => 'Pix',
                SalePayment::METHOD_DEBIT => 'Débito',
                SalePayment::METHOD_CREDIT => 'Crédito',
            ],
        ]);
    }

    public function settle(Request $request, SaleInstallment $installment): RedirectResponse
    {
        $this->authorizeInstallment($request, $installment);

        $data = $request->validate([
            'method' => ['required', 'string', 'in:cash,pix,debit,credit'],
            'installments' => ['nullable', 'integer', 'min:1', 'max:12'],
            'notes' => ['nullable', 'string', 'max:240'],
        ]);

        try {
            /** @var User $user */
            $user = $request->user();
            $settled = $this->installments->settle(
                installment: $installment,
                operator: $user,
                method: $data['method'],
                creditInstallments: (int) ($data['installments'] ?? 1),
                notes: $data['notes'] ?? null,
                ip: $request->ip(),
            );

            $sale = $settled->sale;
            $statusMsg = $sale->isCompleted()
                ? "Parcela {$settled->label()} recebida (".Money::format($settled->amount_cents)."). Venda {$sale->formattedCode()} quitada!"
                : "Parcela {$settled->label()} recebida (".Money::format($settled->amount_cents).'). Restam '.Money::format($sale->balance_cents).'.';

            return redirect()
                ->route('receivables.receipt.show', $settled)
                ->with('toast', $statusMsg);
        } catch (DomainException $e) {
            return back()->withErrors(['settle' => $e->getMessage()]);
        }
    }

    public function writeOff(Request $request, Sale $sale): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($sale->store_id === $user->store_id, 404);
        Gate::authorize('write-off-sale');

        $data = $request->validate(
            ['write_off_reason' => ['required', 'string', 'max:240']],
            ['write_off_reason.required' => 'Informe o motivo da perda.'],
        );

        try {
            $closed = $this->writeOffs->writeOff($sale, $user, $data['write_off_reason'], $request->ip());
        } catch (DomainException $e) {
            return back()->withErrors(['write_off' => $e->getMessage()]);
        }

        return redirect()
            ->route('receivables.index', ['status' => 'lost'])
            ->with('toast', "Venda {$closed->formattedCode()} encerrada por perda (".Money::format($closed->written_off_cents).').');
    }

    public function receiptShow(Request $request, SaleInstallment $installment): View
    {
        $this->authorizeInstallment($request, $installment);
        abort_unless($installment->isPaid(), 404);

        $installment->load(['store', 'sale.receivables', 'paidBy', 'salePayment']);

        return view('receivables.receipt', [
            'installment' => $installment,
            'sale' => $installment->sale,
        ]);
    }

    public function receiptThermal(Request $request, SaleInstallment $installment): View
    {
        $this->authorizeInstallment($request, $installment);
        abort_unless($installment->isPaid(), 404);

        $width = (int) $request->query('w', 80) <= 58 ? 58 : 80;
        $installment->load(['store', 'sale', 'paidBy', 'salePayment']);

        return view('receivables.thermal', [
            'installment' => $installment,
            'sale' => $installment->sale,
            'widthMm' => $width,
        ]);
    }

    public function receiptPdf(Request $request, SaleInstallment $installment): Response
    {
        $this->authorizeInstallment($request, $installment);
        abort_unless($installment->isPaid(), 404);

        $installment->load(['store', 'sale', 'paidBy', 'salePayment']);
        $html = view('pdf.installment-receipt', [
            'installment' => $installment,
            'sale' => $installment->sale,
        ])->render();

        $options = new Options;
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', false);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $code = $installment->sale->formattedCode()."-P{$installment->number}";

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"comprovante-parcela-{$code}.pdf\"",
        ]);
    }

    private function authorizeInstallment(Request $request, SaleInstallment $installment): void
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($installment->store_id === $user->store_id, 404);
    }
}
