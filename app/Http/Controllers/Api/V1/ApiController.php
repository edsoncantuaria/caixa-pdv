<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Cash\CashRegisterService;
use App\Domain\Exceptions\DomainException;
use App\Domain\Sales\SaleService;
use App\Domain\Stock\StockService;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Store;
use App\Models\User;
use App\Models\Webhook;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ApiController extends Controller
{
    public function __construct(
        private readonly CashRegisterService $cash,
        private readonly SaleService $sales,
        private readonly StockService $stock,
    ) {}

    public function me(Request $request): JsonResponse
    {
        /** @var Store $store */
        $store = $request->attributes->get('store');
        /** @var User $user */
        $user = $request->user();

        return response()->json([
            'store' => [
                'id' => $store->id,
                'name' => $store->name,
                'city' => $store->city,
                'mei_enabled' => $store->mei_enabled,
            ],
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'role' => $user->role,
            ],
            'version' => config('pos.version', '0.1.0'),
        ]);
    }

    public function productsIndex(Request $request): JsonResponse
    {
        /** @var Store $store */
        $store = $request->attributes->get('store');
        $products = $store->products()->orderBy('name')->paginate(50);

        return response()->json($products);
    }

    public function productsStore(Request $request): JsonResponse
    {
        /** @var Store $store */
        $store = $request->attributes->get('store');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'variant' => ['nullable', 'string', 'max:80'],
            'sku' => ['nullable', 'string', 'max:40'],
            'barcode' => ['nullable', 'string', 'max:64'],
            'price_cents' => ['required', 'integer', 'min:0'],
            'stock_qty' => ['nullable', 'integer', 'min:0'],
            'min_stock_qty' => ['nullable', 'integer', 'min:0'],
            'track_stock' => ['nullable', 'boolean'],
        ]);

        $product = Product::create([
            'store_id' => $store->id,
            'name' => trim($data['name']),
            'variant' => $data['variant'] ?? null,
            'sku' => $data['sku'] ?? null,
            'barcode' => $data['barcode'] ?? null,
            'price_cents' => (int) $data['price_cents'],
            'stock_qty' => (int) ($data['stock_qty'] ?? 0),
            'min_stock_qty' => (int) ($data['min_stock_qty'] ?? 0),
            'track_stock' => (bool) ($data['track_stock'] ?? true),
            'is_active' => true,
        ]);

        return response()->json(['data' => $product], 201);
    }

    public function adjustStock(Request $request, Product $product): JsonResponse
    {
        /** @var Store $store */
        $store = $request->attributes->get('store');
        abort_unless($product->store_id === $store->id, 404);

        $data = $request->validate([
            'type' => ['required', 'in:in,out,inventory'],
            'qty' => ['required', 'integer', 'min:0'],
            'reason' => ['nullable', 'string', 'max:200'],
        ]);

        try {
            /** @var User $user */
            $user = $request->user();
            $movement = $this->stock->adjust($product, $user, $data['type'], (int) $data['qty'], $data['reason'] ?? 'Ajuste via API');

            return response()->json(['data' => $movement, 'product' => $product->fresh()]);
        } catch (DomainException $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }

    public function activeCashRegister(Request $request): JsonResponse
    {
        /** @var Store $store */
        $store = $request->attributes->get('store');
        $active = $this->cash->activeForStore($store);

        if ($active === null) {
            return response()->json(['data' => null]);
        }

        return response()->json([
            'data' => $active,
            'summary' => $this->cash->summarize($active),
        ]);
    }

    public function salesIndex(Request $request): JsonResponse
    {
        /** @var Store $store */
        $store = $request->attributes->get('store');
        $sales = $store->sales()->with(['items', 'payments'])->latest('sold_at')->paginate(30);

        return response()->json($sales);
    }

    public function salesStore(Request $request): JsonResponse
    {
        /** @var Store $store */
        $store = $request->attributes->get('store');
        /** @var User $user */
        $user = $request->user();

        $data = $request->validate([
            'client_uuid' => ['nullable', 'string', 'max:64'],
            'discount_cents' => ['nullable', 'integer', 'min:0'],
            'customer_name' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:240'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'payments' => ['required', 'array', 'min:1'],
            'payments.*.method' => ['required', 'string'],
            'payments.*.amount_cents' => ['required', 'integer', 'min:1'],
        ]);

        $idempotencyKey = $request->header('Idempotency-Key') ?: ($data['client_uuid'] ?? null);

        try {
            $sale = $this->sales->create(
                store: $store,
                operator: $user,
                items: $data['items'],
                payments: $data['payments'],
                discountCents: (int) ($data['discount_cents'] ?? 0),
                customerName: $data['customer_name'] ?? null,
                notes: $data['notes'] ?? null,
                clientUuid: $idempotencyKey,
                ip: $request->ip(),
            );

            return response()->json([
                'data' => $sale,
                'receipt_public_url' => route('receipts.public', $sale->public_token),
            ], 201);
        } catch (DomainException $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }

    public function salesCancel(Request $request, Sale $sale): JsonResponse
    {
        /** @var Store $store */
        $store = $request->attributes->get('store');
        abort_unless($sale->store_id === $store->id, 404);

        $data = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:240'],
        ]);

        try {
            /** @var User $user */
            $user = $request->user();
            $cancelled = $this->sales->cancel($sale, $user, $data['reason'], $request->ip());

            return response()->json(['data' => $cancelled]);
        } catch (DomainException $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }

    public function webhooksIndex(Request $request): JsonResponse
    {
        /** @var Store $store */
        $store = $request->attributes->get('store');

        return response()->json(['data' => $store->webhooks()->latest()->get()]);
    }

    public function webhooksStore(Request $request): JsonResponse
    {
        /** @var Store $store */
        $store = $request->attributes->get('store');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'url' => ['required', 'url', 'max:500'],
            'events' => ['required', 'array', 'min:1'],
            'events.*' => ['string', 'in:'.implode(',', Webhook::EVENTS)],
        ]);

        $secret = 'whsec_'.Str::random(32);
        $webhook = Webhook::create([
            'store_id' => $store->id,
            'name' => trim($data['name']),
            'url' => trim($data['url']),
            'secret' => $secret,
            'events' => array_values(array_unique($data['events'])),
            'is_active' => true,
        ]);

        return response()->json(['data' => $webhook, 'secret' => $secret], 201);
    }

    public function openApi(): JsonResponse
    {
        $path = base_path('docs/openapi.json');
        if (file_exists($path)) {
            return response()->json(json_decode((string) file_get_contents($path), true));
        }

        return response()->json(['openapi' => '3.1.0', 'info' => ['title' => 'Point Of Sale API', 'version' => '0.1.0']]);
    }
}
