<?php

namespace App\Http\Controllers;

use App\Domain\Exceptions\DomainException;
use App\Domain\Sales\SaleService;
use App\Drivers\Contracts\NotificationDriver;
use App\Drivers\Contracts\PaymentDriver;
use App\Drivers\Contracts\PrinterDriver;
use App\Models\Sale;
use App\Models\User;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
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
            ->with(['operator', 'payments'])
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

        if (in_array($status, [Sale::STATUS_COMPLETED, Sale::STATUS_CANCELLED], true)) {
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
        $sale->load(['store', 'items', 'payments', 'operator', 'cancelledBy', 'cashRegister']);

        $publicUrl = route('receipts.public', $sale->public_token);
        $whatsAppUrl = $this->notifier->buildSaleShareUrl($sale, $publicUrl);
        $pixIntent = $sale->store->pix_key
            ? $this->paymentDriver->createIntent($sale->store, $sale->total_cents, 'REC'.$sale->receipt_number)
            : null;

        return view('receipts.show', [
            'sale' => $sale,
            'publicUrl' => $publicUrl,
            'whatsAppUrl' => $whatsAppUrl,
            'pixIntent' => $pixIntent,
            'canCancel' => Gate::allows('cancel-sale') && ! $sale->isCancelled() && $sale->cashRegister->isOpen(),
        ]);
    }

    public function thermal(Request $request, Sale $sale): View
    {
        $this->authorizeSale($request, $sale);
        $width = (int) $request->query('w', 80) <= 58 ? 58 : 80;
        $sale->load(['store', 'items', 'payments', 'operator']);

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
        $sale->load(['store', 'items', 'payments', 'operator']);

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
            ->with(['store', 'items', 'payments'])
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
