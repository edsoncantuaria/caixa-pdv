<?php

namespace Tests\Feature;

use App\Domain\Cash\CashRegisterService;
use App\Domain\Sales\SaleService;
use App\Domain\Support\Totp;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthRolesAndSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_registration_pin_switch_role_enforcement_and_receipts(): void
    {
        // Cadastro cria loja + dono e leva para primeiros passos
        $res = $this->post('/criar-conta', [
            'store_name' => 'Barbearia Sol',
            'name' => 'Carlos Silva',
            'email' => 'carlos@sol.test',
            'password' => 'SenhaForte123!',
            'password_confirmation' => 'SenhaForte123!',
            'pin' => '1111',
        ]);
        $res->assertRedirect('/primeiros-passos');

        $owner = User::where('email', 'carlos@sol.test')->firstOrFail();
        $store = $owner->store;

        // Adiciona operador caixa
        $this->actingAs($owner)->post('/configuracoes/equipe', [
            'name' => 'Lucas Caixa',
            'email' => 'lucas@sol.test',
            'role' => 'cashier',
            'password' => 'SenhaForte123!',
            'pin' => '2222',
        ])->assertRedirect();

        $cashier = User::where('email', 'lucas@sol.test')->firstOrFail();

        // Troca rápida por PIN muda usuário autenticado
        $this->actingAs($owner)->post('/operador/pin', ['pin' => '2222'])->assertRedirect();
        $this->assertAuthenticatedAs($cashier);

        // Permissões no backend: caixa não acessa relatórios, integrações nem cadastra produto
        $this->actingAs($cashier)->get('/relatorios')->assertForbidden();
        $this->actingAs($cashier)->get('/integracoes')->assertForbidden();
        $this->actingAs($cashier)->post('/estoque', ['name' => 'X', 'price' => '10,00', 'stock_qty' => 1, 'min_stock_qty' => 0])->assertForbidden();

        // Dono cria produto, abre caixa, faz venda e baixa PDF + link público
        $product = Product::create([
            'store_id' => $store->id,
            'name' => 'Corte masculino',
            'price_cents' => 4500,
            'stock_qty' => 10,
            'min_stock_qty' => 1,
            'track_stock' => false,
        ]);

        app(CashRegisterService::class)->open($store, $owner, 5000);
        $sale = app(SaleService::class)->create($store, $cashier, [['product_id' => $product->id, 'qty' => 1]], [['method' => 'pix', 'amount_cents' => 4500]]);

        $this->actingAs($owner)->get("/recibos/{$sale->id}/pdf")
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->actingAs($owner)->get("/recibos/{$sale->id}/termico?w=58")
            ->assertOk()
            ->assertSee('NÃO É DOCUMENTO FISCAL');

        // Link público funciona sem login
        $this->app['auth']->logout();
        $this->get("/r/{$sale->public_token}")
            ->assertOk()
            ->assertSee('Barbearia Sol')
            ->assertSee('R$ 45,00');
    }

    public function test_totp_login_enforcement_and_cross_store_isolation(): void
    {
        $storeA = Store::create(['name' => 'Loja A', 'city' => 'RJ']);
        $storeB = Store::create(['name' => 'Loja B', 'city' => 'SP']);

        $secret = Totp::generateSecret();
        $userA = User::create([
            'store_id' => $storeA->id,
            'name' => 'A',
            'email' => 'a@test.local',
            'role' => 'owner',
            'password' => Hash::make('SenhaForte123!'),
            'totp_secret' => $secret,
            'totp_enabled_at' => now(),
        ]);

        $userB = User::create([
            'store_id' => $storeB->id,
            'name' => 'B',
            'email' => 'b@test.local',
            'role' => 'owner',
            'password' => Hash::make('SenhaForte123!'),
        ]);

        // Login sem código TOTP falha
        $this->post('/entrar', ['email' => 'a@test.local', 'password' => 'SenhaForte123!'])
            ->assertSessionHasErrors('totp_code');

        // Login com código TOTP válido passa
        $this->post('/entrar', [
            'email' => 'a@test.local',
            'password' => 'SenhaForte123!',
            'totp_code' => Totp::code($secret),
        ])->assertRedirect();

        // Isolamento de recurso entre lojas
        $prodB = Product::create(['store_id' => $storeB->id, 'name' => 'Item B', 'price_cents' => 100, 'stock_qty' => 5]);
        $this->actingAs($userA)->put("/estoque/{$prodB->id}", ['name' => 'Hack', 'price' => '1,00', 'min_stock_qty' => 0])
            ->assertNotFound();

        // Exportar tudo em JSON e apagar conta
        $this->actingAs($userB)->get('/configuracoes/exportar-tudo')->assertOk()->assertJsonPath('store.name', 'Loja B');
        $this->actingAs($userB)->delete('/configuracoes/conta', ['confirm_email' => 'b@test.local'])->assertRedirect('/');
        $this->assertDatabaseMissing('stores', ['id' => $storeB->id]);
    }
}
