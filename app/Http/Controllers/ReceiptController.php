<?php

namespace App\Http\Controllers;

use App\Domain\Exceptions\DomainException;
use App\Domain\Sales\SaleService;
use App\Drivers\Contracts\NotificationDriver;
use App\Drivers\Contracts\PaymentDriver;
use App\Drivers\Contracts\PrinterDriver;
use App\Models\Sale;
use App\Models\SaleInstallment;
use App\Models\User;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ReceiptController extends Controller
{
    public function __construct(
        private readonly SaleService $sales,
        private readonly PrinterDriver $printer,
        private readonly NotificationDriver $notifier,
        private readonly PaymentDriver $paymentDriver,
    ) {}

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');

        $query = $user->store->sales()
            ->with(['operator', 'payments', 'receivables'])
            ->latest('sold_at');

        if ($search !== '') {
            $digits = preg_replace('/\D/', '', $search);
            $query->where(function ($q) use ($search, $digits) {
                $q->where('customer_name', 'like', "%{$search}%");
                if ($digits !== '') {
                    $q->orWhere('receipt_number', (int) $digits);
                }
            });
        }

        if (in_array($status, [...Sale::SOLD_STATUSES, Sale::STATUS_CANCELLED], true)) {
            $query->where('status', $status);
        }

        return view('sales.index', [
            'sales' => $query->paginate(20)->withQueryString(),
            'search' => $search,
            'status' => $status,
        ]);
    }

    public function show(Request $request, Sale $sale): View
    {
        $this->authorizeSale($request, $sale);
        $sale->load(['store', 'items', 'payments', 'installments.paidBy', 'operator', 'cancelledBy', 'writtenOffBy', 'cashRegister']);

        $publicUrl = route('receipts.public', $sale->public_token);
        $whatsAppUrl = $this->notifier->buildSaleShareUrl($sale, $publicUrl);
        $pixIntent = $sale->store->pix_key
            ? $this->paymentDriver->createIntent($sale->store, $sale->total_cents, 'REC'.$sale->receipt_number)
            : null;

        // Navegação entre recibos (v4): as vendas do mesmo turno viram uma
        // lista acima do cupom, que troca o recibo exibido sem sair da tela.
        $siblings = $sale->cashRegister->sales()
            ->with(['items', 'payments', 'installments.paidBy', 'operator'])
            ->orderBy('receipt_number')
            ->limit(12)
            ->get()
            ->map(fn (Sale $s) => $this->salePayload($s))
            ->values();

        $hasPaidInstallment = $sale->installments
            ->where('kind', SaleInstallment::KIND_RECEIVABLE)
            ->where('status', SaleInstallment::STATUS_PAID)
            ->isNotEmpty();

        return view('receipts.show', [
            'sale' => $sale,
            'siblings' => $siblings,
            'initialIndex' => $siblings->search(fn (array $s) => $s['id'] === $sale->id),
            'publicUrl' => $publicUrl,
            'whatsAppUrl' => $whatsAppUrl,
            'pixIntent' => $pixIntent,
            'hasPaidInstallment' => $hasPaidInstallment,
            'canCancel' => Gate::allows('cancel-sale') && ! $sale->isCancelled() && ! $hasPaidInstallment && $sale->cashRegister->isOpen(),
        ]);
    }

    /**
     * Dados de uma venda para o cupom navegável do recibo (v4).
     *
     * @return array<string, mixed>
     */
    private function salePayload(Sale $sale): array
    {
        return [
            'id' => $sale->id,
            'code' => $sale->formattedCode(),
            'sold_at' => Carbon::parse($sale->sold_at)->timezone(config('pos.timezone'))->format('d/m/Y \à\s H:i'),
            'operator' => $sale->operator->name ?? '-',
            'customer_name' => $sale->customer_name,
            'items' => $sale->items->map(fn ($item) => [
                'name' => $item->product_name,
                'variant' => $item->product_variant,
                'qty' => (int) $item->qty,
                'unit_price_cents' => (int) $item->unit_price_cents,
                'total_cents' => (int) $item->total_cents,
            ])->values(),
            'subtotal_cents' => (int) $sale->subtotal_cents,
            'discount_cents' => (int) $sale->discount_cents,
            'total_cents' => (int) $sale->total_cents,
            'paid_cents' => (int) $sale->netPaidCents(),
            'balance_cents' => (int) $sale->balance_cents,
            'change_cents' => (int) $sale->change_cents,
            'status' => $sale->status,
            'status_label' => $sale->statusLabel(),
            'is_partial' => $sale->isPartial(),
            'is_written_off' => $sale->isWrittenOff(),
            'written_off_cents' => (int) $sale->written_off_cents,
            'written_off_by' => $sale->writtenOffBy?->name,
            'write_off_reason' => $sale->write_off_reason,
            'payments' => $sale->payments->whereNull('sale_installment_id')->map(fn ($p) => [
                'label' => $p->displayLabel(),
                'amount_cents' => (int) $p->amount_cents,
            ])->values(),
            'receivables' => $sale->installments
                ->where('kind', SaleInstallment::KIND_RECEIVABLE)
                ->values()
                ->map(fn (SaleInstallment $inst): array => [
                    'id' => $inst->id,
                    'label' => $inst->label(),
                    'due_date' => Carbon::parse($inst->due_date)->format('d/m/Y'),
                    'amount_cents' => (int) $inst->amount_cents,
                    'status' => $inst->status,
                    'status_label' => $inst->statusLabel(),
                    'is_paid' => $inst->isPaid(),
                    'is_overdue' => $inst->isOverdue(),
                    'paid_at' => $inst->paid_at ? Carbon::parse($inst->paid_at)->timezone(config('pos.timezone'))->format('d/m/Y H:i') : null,
                    'paid_method_label' => $inst->paidMethodLabel(),
                    'receipt_url' => $inst->isPaid() ? route('receivables.receipt.show', $inst) : null,
                ])->all(),
            'reprint_count' => (int) $sale->reprint_count,
            'is_cancelled' => $sale->isCancelled(),
            'cancelled_by' => $sale->cancelledBy?->name,
            'cancel_reason' => $sale->cancel_reason,
            'receipt_url' => route('receipts.show', $sale),
            'thermal_80_url' => route('receipts.thermal', ['sale' => $sale, 'w' => 80]),
            'thermal_58_url' => route('receipts.thermal', ['sale' => $sale, 'w' => 58]),
            'pdf_url' => route('receipts.pdf', $sale),
            'reprint_url' => route('receipts.reprint', $sale),
            'cancel_url' => route('receipts.cancel', $sale),
        ];
    }

    public function thermal(Request $request, Sale $sale): View
    {
        $this->authorizeSale($request, $sale);
        $width = (int) $request->query('w', 80) <= 58 ? 58 : 80;
        $sale->load(['store', 'items', 'payments', 'installments', 'operator']);

        return view('receipts.thermal', [
            'sale' => $sale,
            'widthMm' => $width,
        ]);
    }

    public function reprint(Request $request, Sale $sale): RedirectResponse
    {
        $this->authorizeSale($request, $sale);
        /** @var User $user */
        $user = $request->user();
        $this->sales->recordReprint($sale, $user, $request->ip());

        return redirect()->route('receipts.thermal', ['sale' => $sale, 'w' => $request->input('w', 80)])
            ->with('toast', 'Via de reimpressão registrada na auditoria.');
    }

    public function escpos(Request $request, Sale $sale): JsonResponse
    {
        $this->authorizeSale($request, $sale);
        $width = (int) $request->query('w', 80) <= 58 ? 58 : 80;

        return response()->json($this->printer->formatReceipt($sale, $width));
    }

    public function pdf(Request $request, Sale $sale): Response
    {
        $this->authorizeSale($request, $sale);
        $sale->load(['store', 'items', 'payments', 'installments', 'operator']);

        $html = view('pdf.receipt', ['sale' => $sale])->render();
        $options = new Options;
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', false);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="recibo-'.$sale->formattedCode().'.pdf"',
        ]);
    }

    public function cancel(Request $request, Sale $sale): RedirectResponse
    {
        $this->authorizeSale($request, $sale);
        Gate::authorize('cancel-sale');

        $data = $request->validate([
            'cancel_reason' => ['required', 'string', 'min:3', 'max:240'],
        ]);

        try {
            /** @var User $user */
            $user = $request->user();
            $this->sales->cancel($sale, $user, $data['cancel_reason'], $request->ip());

            return back()->with('toast', "Venda {$sale->formattedCode()} cancelada e itens devolvidos ao estoque.");
        } catch (DomainException $e) {
            return back()->withErrors(['cancel_reason' => $e->getMessage()]);
        }
    }

    public function publicShow(string $token): View
    {
        $sale = Sale::query()
            ->where('public_token', $token)
            ->with(['store', 'items', 'payments', 'installments'])
            ->firstOrFail();

        return view('receipts.public', ['sale' => $sale]);
    }

    private function authorizeSale(Request $request, Sale $sale): void
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($sale->store_id === $user->store_id, 404);
    }
}
