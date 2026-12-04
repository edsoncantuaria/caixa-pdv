<?php

namespace Tests\Feature;

use App\Domain\Cash\CashRegisterService;
use App\Domain\Webhooks\WebhookDispatcher;
use App\Models\ApiToken;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Models\Webhook;
use App\Models\WebhookDelivery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ApiAndWebhookTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_endpoint_and_openapi_spec(): void
    {
        $this->getJson('/health')
            ->assertOk()
            ->assertJson(['status' => 'ok', 'db' => 'ok', 'version' => '0.1.0']);

        $this->getJson('/api/v1/openapi.json')
            ->assertOk()
            ->assertJsonPath('openapi', '3.1.0');
    }

    public function test_api_v1_scopes_idempotent_sale_and_signed_webhook_delivery(): void
    {
        Http::fake([
            'https://erp.exemplo.test/*' => Http::response(['received' => true], 200),
        ]);

        $store = Store::create(['name' => 'Loja API', 'city' => 'Rio de Janeiro']);
        $owner = User::create([
            'store_id' => $store->id,
            'name' => 'Dono API',
            'email' => 'api@loja.test',
            'role' => User::ROLE_OWNER,
            'password' => Hash::make('SenhaForte123!'),
        ]);

        $plainReadOnly = 'pos_live_readonly_token_1234567890';
        ApiToken::create([
            'store_id' => $store->id,
            'user_id' => $owner->id,
            'name' => 'Leitura',
            'prefix' => 'pos_live_reado',
            'token_hash' => hash('sha256', $plainReadOnly),
            'scopes' => ['catalog:read', 'sales:read'],
        ]);

        $plainFull = 'pos_live_full_token_1234567890';
        ApiToken::create([
            'store_id' => $store->id,
            'user_id' => $owner->id,
            'name' => 'Full',
            'prefix' => 'pos_live_full_',
            'token_hash' => hash('sha256', $plainFull),
            'scopes' => ApiToken::AVAILABLE_SCOPES,
        ]);

        $webhook = Webhook::create([
            'store_id' => $store->id,
            'name' => 'ERP Bling Fake',
            'url' => 'https://erp.exemplo.test/pos-hook',
            'secret' => 'whsec_segredo_teste',
            'events' => ['sale.created', 'sale.cancelled'],
            'is_active' => true,
        ]);

        // Sem token -> 401
        $this->getJson('/api/v1/me')->assertUnauthorized();

        // Token só leitura tentando criar produto -> 403
        $this->withToken($plainReadOnly)
            ->postJson('/api/v1/products', ['name' => 'X', 'price_cents' => 100])
            ->assertForbidden();

        // Token completo cria produto
        $prodRes = $this->withToken($plainFull)
            ->postJson('/api/v1/products', ['name' => 'Caneca', 'price_cents' => 2500, 'stock_qty' => 10])
            ->assertCreated();
        $productId = (int) $prodRes->json('data.id');

        app(CashRegisterService::class)->open($store, $owner, 5000);

        // Cria venda via API com Idempotency-Key
        $salePayload = [
            'items' => [['product_id' => $productId, 'qty' => 2]],
            'payments' => [['method' => 'pix', 'amount_cents' => 5000]],
        ];

        $s1 = $this->withToken($plainFull)
            ->withHeader('Idempotency-Key', 'idem-api-001')
            ->postJson('/api/v1/sales', $salePayload)
            ->assertCreated();

        $s2 = $this->withToken($plainFull)
            ->withHeader('Idempotency-Key', 'idem-api-001')
            ->postJson('/api/v1/sales', $salePayload)
            ->assertCreated();

        $this->assertSame($s1->json('data.id'), $s2->json('data.id'));
        $this->assertSame(8, Product::findOrFail($productId)->stock_qty);

        // Webhook foi disparado, entregue e assinado com HMAC-SHA256 válido
        $delivery = WebhookDelivery::where('webhook_id', $webhook->id)->where('event_name', 'sale.created')->firstOrFail();
        $this->assertSame('delivered', $delivery->status);
        $this->assertSame(200, $delivery->http_status);

        Http::assertSent(function ($request) use ($webhook) {
            $sig = $request->header('X-POS-Signature')[0] ?? '';
            $expected = WebhookDispatcher::sign($request->body(), (string) $webhook->secret);

            return $request->url() === 'https://erp.exemplo.test/pos-hook'
                && hash_equals($expected, $sig)
                && ($request->header('X-POS-Event')[0] ?? '') === 'sale.created';
        });
    }
}
