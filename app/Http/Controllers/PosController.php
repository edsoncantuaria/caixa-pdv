<?php

namespace App\Http\Controllers;

use App\Domain\Audit\AuditService;
use App\Domain\Cash\CashRegisterService;
use App\Domain\Exceptions\DomainException;
use App\Domain\Sales\SaleService;
use App\Drivers\Contracts\PaymentDriver;
use App\Drivers\Contracts\PrinterDriver;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SalePayment;
use App\Models\Store;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class PosController extends Controller
{
    private const CHECKOUT_RULES = [
        'client_uuid' => ['nullable', 'string', 'max:64'],
        'discount_cents' => ['nullable', 'integer', 'min:0'],
        'customer_name' => ['nullable', 'string', 'max:120'],
        'notes' => ['nullable', 'string', 'max:240'],
        'items' => ['required', 'array', 'min:1'],
        'items.*.product_id' => ['required', 'integer'],
        'items.*.qty' => ['required', 'integer', 'min:1'],
        'payments' => ['present', 'array'],
        'payments.*.method' => ['required', 'string'],
        'payments.*.amount_cents' => ['required', 'integer', 'min:1'],
        'payments.*.installments' => ['nullable', 'integer', 'min:1', 'max:12'],
        'receivables' => ['nullable', 'array', 'max:12'],
        'receivables.*.amount_cents' => ['required', 'integer', 'min:1'],
        'receivables.*.due_date' => ['required', 'date'],
    ];

    private const SYNC_RULES = [
        'sales' => ['required', 'array', 'min:1', 'max:50'],
        'sales.*.client_uuid' => ['required', 'string', 'max:64'],
        'sales.*.sold_at' => ['nullable', 'date'],
        'sales.*.discount_cents' => ['nullable', 'integer', 'min:0'],
        'sales.*.customer_name' => ['nullable', 'string', 'max:120'],
        'sales.*.notes' => ['nullable', 'string', 'max:240'],
        'sales.*.items' => ['required', 'array', 'min:1'],
        'sales.*.items.*.product_id' => ['required', 'integer'],
        'sales.*.items.*.qty' => ['required', 'integer', 'min:1'],
        'sales.*.items.*.unit_price_cents' => ['nullable', 'integer', 'min:0'],
        'sales.*.payments' => ['present', 'array'],
        'sales.*.payments.*.method' => ['required', 'string'],
        'sales.*.payments.*.amount_cents' => ['required', 'integer', 'min:1'],
        'sales.*.payments.*.installments' => ['nullable', 'integer', 'min:1', 'max:12'],
        'sales.*.receivables' => ['nullable', 'array', 'max:12'],
        'sales.*.receivables.*.amount_cents' => ['required', 'integer', 'min:1'],
        'sales.*.receivables.*.due_date' => ['required', 'date'],
    ];

    public function __construct(
        private readonly CashRegisterService $cash,
        private readonly SaleService $sales,
        private readonly PaymentDriver $paymentDriver,
        private readonly PrinterDriver $printerDriver,
        private readonly AuditService $audit,
    ) {}

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $store = $user->store;
        $activeRegister = $this->cash->activeForStore($store);
        $topIds = $this->topSellerIds($store);

        $products = $store->products()
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(fn ($product) => $this->terminalProduct($product, $topIds));

        $recentSales = $activeRegister
            ? $activeRegister->sales()->with('payments')->latest('sold_at')->limit(5)->get()
            : collect();

        return view('pos.index', [
            'store' => $store,
            'activeRegister' => $activeRegister,
            'categories' => $store->categories()->orderBy('sort_order')->orderBy('name')->get(),
            'productsJson' => $products->values(),
            'recentSales' => $recentSales,
            'paymentMethods' => SalePayment::METHODS,
        ]);
    }

    /**
     * @return array<int, int>
     */
    private function topSellerIds(Store $store): array
    {
        return SaleItem::query()
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.store_id', $store->id)
            ->where('sales.status', '!=', Sale::STATUS_CANCELLED)
            ->where('sales.sold_at', '>=', Carbon::now()->subDays(30))
            ->whereNotNull('sale_items.product_id')
            ->groupBy('sale_items.product_id')
            ->orderByRaw('SUM(sale_items.qty) DESC')
            ->limit(3)
            ->pluck('sale_items.product_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * @param  array<int, int>  $topIds
     * @return array<string, mixed>
     */
    private function terminalProduct(Product $product, array $topIds): array
    {
        return [
            'id' => $product->id,
            'category_id' => $product->category_id,
            'name' => $product->name,
            'variant' => $product->variant,
            'display_name' => $product->displayName(),
            'sku' => $product->sku,
            'barcode' => $product->barcode,
            'price_cents' => $product->price_cents,
            'stock_qty' => $product->stock_qty,
            'min_stock_qty' => $product->min_stock_qty,
            'track_stock' => $product->track_stock,
            'low_stock' => $product->isLowStock(),
            'top_seller' => in_array((int) $product->id, $topIds, true),
        ];
    }

    public function checkout(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validate(self::CHECKOUT_RULES);

        try {
            $sale = $this->sales->create(
                store: $user->store,
                operator: $user,
                items: $data['items'],
                payments: $data['payments'],
                discountCents: (int) ($data['discount_cents'] ?? 0),
                customerName: $data['customer_name'] ?? null,
                notes: $data['notes'] ?? null,
                clientUuid: $data['client_uuid'] ?? null,
                syncedFromOffline: false,
                ip: $request->ip(),
                receivables: $data['receivables'] ?? [],
            );

            return response()->json(['ok' => true, 'sale' => $this->salePayload($sale)], 201);
        } catch (DomainException $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function salePayload(Sale $sale): array
    {
        return [
            'id' => $sale->id,
            'code' => $sale->formattedCode(),
            'status' => $sale->status,
            'total_cents' => $sale->total_cents,
            'paid_cents' => $sale->netPaidCents(),
            'balance_cents' => $sale->balance_cents,
            'change_cents' => $sale->change_cents,
            'receipt_url' => route('receipts.show', $sale),
            'thermal_url' => route('receipts.thermal', $sale),
            'pdf_url' => route('receipts.pdf', $sale),
            'public_url' => route('receipts.public', $sale->public_token),
        ];
    }

    public function syncOffline(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validate(self::SYNC_RULES);

        $results = [];
        foreach ($data['sales'] as $entry) {
            $results[] = $this->syncSale($user, $entry, $request->ip());
        }

        return response()->json(['ok' => true, 'results' => $results]);
    }

    /**
     * @param  array<string, mixed>  $entry
     * @return array<string, mixed>
     */
    private function syncSale(User $user, array $entry, ?string $ip): array
    {
        try {
            $sale = $this->sales->create(
                store: $user->store,
                operator: $user,
                items: $entry['items'],
                payments: $entry['payments'],
                discountCents: (int) ($entry['discount_cents'] ?? 0),
                customerName: $entry['customer_name'] ?? null,
                notes: $entry['notes'] ?? null,
                clientUuid: $entry['client_uuid'],
                syncedFromOffline: true,
                soldAt: isset($entry['sold_at']) ? Carbon::parse($entry['sold_at']) : now(),
                ip: $ip,
                receivables: $entry['receivables'] ?? [],
            );

            return [
                'client_uuid' => $entry['client_uuid'],
                'status' => 'synced',
                'sale_id' => $sale->id,
                'code' => $sale->formattedCode(),
                'stock_conflict' => $sale->stock_conflict,
            ];
        } catch (DomainException $e) {
            return [
                'client_uuid' => $entry['client_uuid'],
                'status' => 'error',
                'error' => $e->getMessage(),
            ];
        }
    }

    public function pixIntent(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validate([
            'amount_cents' => ['required', 'integer', 'min:1'],
            'reference' => ['nullable', 'string', 'max:25'],
        ]);

        $intent = $this->paymentDriver->createIntent(
            $user->store,
            (int) $data['amount_cents'],
            ($data['reference'] ?? null) ?: 'POS'.now()->format('His'),
        );

        return response()->json($intent);
    }

    public function kickDrawer(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $cmd = $this->printerDriver->drawerKickCommand();

        $this->audit->log($user->store_id, $user, 'drawer.kicked', null, null, ['driver' => $this->printerDriver->name()], $request->ip());

        return response()->json([
            'ok' => true,
            'driver' => $this->printerDriver->name(),
            'escpos_base64' => $cmd,
        ]);
    }
}
