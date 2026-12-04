<?php

namespace Tests\Feature;

use App\Models\NfeImport;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class NfeImportTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{0: Store, 1: User, 2: User}
     */
    private function createStoreWithUsers(): array
    {
        $store = Store::create([
            'name' => 'Loja NF-e',
            'document' => '00000000000191',
            'city' => 'Rio de Janeiro',
        ]);

        $owner = User::create([
            'store_id' => $store->id,
            'name' => 'Dona',
            'email' => 'dona@nfe.test',
            'role' => User::ROLE_OWNER,
            'password' => Hash::make('SenhaForte123!'),
        ]);

        $cashier = User::create([
            'store_id' => $store->id,
            'name' => 'Operador',
            'email' => 'operador@nfe.test',
            'role' => User::ROLE_CASHIER,
            'password' => Hash::make('SenhaForte123!'),
        ]);

        return [$store, $owner, $cashier];
    }

    private function fixturePath(string $name = 'nfe-exemplo.xml'): string
    {
        return base_path('database/fixtures/nfe/'.$name);
    }

    private function fixtureUpload(string $name = 'nfe-exemplo.xml'): UploadedFile
    {
        return new UploadedFile($this->fixturePath($name), $name, 'application/xml', null, true);
    }

    /**
     * @return array<string, mixed>
     */
    private function previewPayload(): array
    {
        $this->get(route('nfe.show'))->assertOk();

        return session('nfe_preview');
    }

    public function test_usuario_sem_permissao_recebe_403(): void
    {
        [, , $cashier] = $this->createStoreWithUsers();

        $this->actingAs($cashier)->get(route('nfe.create'))->assertForbidden();
        $this->actingAs($cashier)->post(route('nfe.preview'))->assertForbidden();
        $this->actingAs($cashier)->get(route('nfe.history'))->assertForbidden();
    }

    public function test_previa_vincula_por_ean_sku_e_nome_e_sugere_novo(): void
    {
        [$store, $owner] = $this->createStoreWithUsers();

        $byEan = Product::create([
            'store_id' => $store->id,
            'name' => 'Cafe Antigo',
            'barcode' => '7891000000011',
            'price_cents' => 1000,
            'stock_qty' => 2,
        ]);
        $bySku = Product::create([
            'store_id' => $store->id,
            'name' => 'Acucar Antigo',
            'sku' => 'ACU-500',
            'price_cents' => 1500,
            'stock_qty' => 1,
        ]);
        $byName = Product::create([
            'store_id' => $store->id,
            'name' => 'BISCOITO SORTIDO 200G',
            'price_cents' => 2500,
            'stock_qty' => 0,
        ]);

        $response = $this->actingAs($owner)->post(route('nfe.preview'), [
            'xml_file' => $this->fixtureUpload(),
        ]);

        $response->assertRedirect(route('nfe.show'));
        $response->assertSessionHas('nfe_preview');

        $show = $this->actingAs($owner)->get(route('nfe.show'));
        $show->assertOk();
        $show->assertSee('CAFE TORRADO 500G');
        $show->assertSee('Código de barras');
        $show->assertSee('SKU');
        $show->assertSee('Nome');
        $show->assertSee('nenhum código/nome correspondente');
        $show->assertSee((string) $byEan->stock_qty);
        $show->assertSee((string) $bySku->stock_qty);
        $show->assertSee((string) $byName->stock_qty);
    }

    public function test_aplicar_cria_e_soma_estoque_atualiza_custo_e_registra_historico(): void
    {
        [$store, $owner] = $this->createStoreWithUsers();

        $existing = Product::create([
            'store_id' => $store->id,
            'name' => 'Cafe Estoque',
            'barcode' => '7891000000011',
            'price_cents' => 1200,
            'cost_cents' => 400,
            'stock_qty' => 10,
            'min_stock_qty' => 1,
        ]);

        $this->actingAs($owner)->post(route('nfe.preview'), [
            'xml_file' => $this->fixtureUpload(),
        ])->assertRedirect(route('nfe.show'));

        $this->actingAs($owner)->get(route('nfe.show'))->assertOk();

        $response = $this->actingAs($owner)->post(route('nfe.apply'), [
            'items' => [
                0 => [
                    'action' => 'existing',
                    'product_id' => $existing->id,
                    'qty' => 10,
                    'cost_price' => '5,00',
                ],
                1 => [
                    'action' => 'create',
                    'qty' => 5,
                    'cost_price' => '12,90',
                    'sell_price' => '18,90',
                    'category_name' => 'Mercearia',
                ],
                2 => [
                    'action' => 'ignore',
                    'qty' => 3,
                ],
                3 => [
                    'action' => 'create',
                    'qty' => 2,
                    'cost_price' => '8,00',
                    'sell_price' => '15,00',
                ],
            ],
        ]);

        $response->assertRedirect(route('nfe.history'));
        $response->assertSessionHas('toast');

        $existing->refresh();
        $this->assertSame(20, $existing->stock_qty);
        $this->assertSame(500, $existing->cost_cents);

        $createdSugar = Product::where('store_id', $store->id)->where('sku', 'ACU-500')->first();
        $this->assertNotNull($createdSugar);
        $this->assertSame(5, $createdSugar->stock_qty);
        $this->assertSame(1290, $createdSugar->cost_cents);
        $this->assertSame(1890, $createdSugar->price_cents);
        $this->assertSame('ACUCAR REFINADO 1KG', $createdSugar->name);
        $this->assertSame('Mercearia', $createdSugar->category?->name);

        $createdCheese = Product::where('store_id', $store->id)->where('sku', 'QJO-KG')->first();
        $this->assertNotNull($createdCheese);
        $this->assertSame(2, $createdCheese->stock_qty);
        $this->assertSame(800, $createdCheese->cost_cents);

        $this->assertDatabaseCount('nfe_imports', 1);
        $import = NfeImport::firstOrFail();
        $this->assertSame($store->id, $import->store_id);
        $this->assertSame('35260312345678000199550010000012341000012348', $import->access_key);
        $this->assertSame(3, $import->items_count);
        $this->assertSame(18950, $import->total_cents);

        $this->assertDatabaseHas('audit_logs', [
            'store_id' => $store->id,
            'action' => 'nfe.imported',
            'subject_type' => 'nfe_import',
            'subject_id' => $import->id,
        ]);

        $movement = $existing->stockMovements()->latest('id')->first();
        $this->assertNotNull($movement);
        $this->assertSame('in', $movement->type);
        $this->assertSame(10, $movement->qty_delta);
        $this->assertStringContainsString('NF-e nº 1234 série 1', (string) $movement->reason);
        $this->assertStringContainsString('0012348', (string) $movement->reason);
    }

    public function test_idempotencia_por_chave_bloqueia_segunda_importacao(): void
    {
        [$store, $owner] = $this->createStoreWithUsers();

        $this->actingAs($owner)->post(route('nfe.preview'), [
            'xml_file' => $this->fixtureUpload(),
        ])->assertRedirect(route('nfe.show'));
        $this->actingAs($owner)->get(route('nfe.show'))->assertOk();

        $payload = [
            'items' => [
                0 => ['action' => 'create', 'qty' => 1, 'cost_price' => '5,00', 'sell_price' => '9,00'],
                1 => ['action' => 'ignore', 'qty' => 0],
                2 => ['action' => 'ignore', 'qty' => 0],
                3 => ['action' => 'ignore', 'qty' => 0],
            ],
        ];

        $this->actingAs($owner)->post(route('nfe.apply'), $payload)->assertRedirect(route('nfe.history'));
        $this->assertDatabaseCount('nfe_imports', 1);
        $stockAfterFirst = (int) Product::where('store_id', $store->id)->sum('stock_qty');

        $this->actingAs($owner)->post(route('nfe.preview'), [
            'xml_file' => $this->fixtureUpload(),
        ])->assertRedirect(route('nfe.show'));
        $this->actingAs($owner)->get(route('nfe.show'))->assertOk();

        $response = $this->actingAs($owner)->post(route('nfe.apply'), $payload);
        $response->assertRedirect(route('nfe.show'));
        $response->assertSessionHasErrors(['nfe']);

        $this->assertDatabaseCount('nfe_imports', 1);
        $this->assertSame($stockAfterFirst, (int) Product::where('store_id', $store->id)->sum('stock_qty'));
    }

    public function test_idor_entre_lojas_nao_permite_vincular_produto_de_outra_loja(): void
    {
        [$storeA, $ownerA] = $this->createStoreWithUsers();
        $storeB = Store::create(['name' => 'Loja B', 'city' => 'Niteroi']);
        $ownerB = User::create([
            'store_id' => $storeB->id,
            'name' => 'Dono B',
            'email' => 'donob@nfe.test',
            'role' => User::ROLE_OWNER,
            'password' => Hash::make('SenhaForte123!'),
        ]);

        $foreignProduct = Product::create([
            'store_id' => $storeA->id,
            'name' => 'Produto da Loja A',
            'barcode' => '7891000000011',
            'price_cents' => 1000,
            'stock_qty' => 5,
        ]);

        $this->actingAs($ownerB)->post(route('nfe.preview'), [
            'xml_file' => $this->fixtureUpload(),
        ])->assertRedirect(route('nfe.show'));
        $this->actingAs($ownerB)->get(route('nfe.show'))->assertOk();

        $response = $this->actingAs($ownerB)->post(route('nfe.apply'), [
            'items' => [
                0 => [
                    'action' => 'existing',
                    'product_id' => $foreignProduct->id,
                    'qty' => 1,
                    'cost_price' => '5,00',
                ],
                1 => ['action' => 'ignore', 'qty' => 0],
                2 => ['action' => 'ignore', 'qty' => 0],
                3 => ['action' => 'ignore', 'qty' => 0],
            ],
        ]);

        $response->assertSessionHasErrors(['nfe']);
        $this->assertSame(5, $foreignProduct->fresh()->stock_qty);
        $this->assertDatabaseCount('nfe_imports', 0);

        $history = $this->actingAs($ownerB)->get(route('nfe.history'));
        $history->assertOk();
        $history->assertDontSee('DISTRIBUIDORA EXEMPLO LTDA');
    }

    public function test_quantidade_zero_e_ignorada(): void
    {
        [$store, $owner] = $this->createStoreWithUsers();

        $this->actingAs($owner)->post(route('nfe.preview'), [
            'xml_file' => $this->fixtureUpload(),
        ])->assertRedirect(route('nfe.show'));
        $this->actingAs($owner)->get(route('nfe.show'))->assertOk();

        $response = $this->actingAs($owner)->post(route('nfe.apply'), [
            'items' => [
                0 => ['action' => 'create', 'qty' => 0, 'cost_price' => '5,00', 'sell_price' => '9,00'],
                1 => ['action' => 'ignore', 'qty' => 0],
                2 => ['action' => 'ignore', 'qty' => 0],
                3 => ['action' => 'ignore', 'qty' => 0],
            ],
        ]);

        $response->assertSessionHasErrors(['nfe']);
        $this->assertDatabaseCount('nfe_imports', 0);
        $this->assertSame(0, Product::where('store_id', $store->id)->count());
    }

    public function test_xml_invalido_mostra_erro_na_previa(): void
    {
        [, $owner] = $this->createStoreWithUsers();

        $response = $this->from(route('nfe.create'))->actingAs($owner)->post(route('nfe.preview'), [
            'xml_file' => $this->fixtureUpload('nfe-invalida.xml'),
        ]);

        $response->assertRedirect(route('nfe.create'));
        $response->assertSessionHasErrors(['xml_file']);
    }

    public function test_mesma_nfe_pode_ser_importada_por_lojas_diferentes(): void
    {
        [$storeA, $ownerA] = $this->createStoreWithUsers();
        $storeB = Store::create(['name' => 'Loja B', 'city' => 'Niteroi']);
        $ownerB = User::create([
            'store_id' => $storeB->id,
            'name' => 'Dono B',
            'email' => 'donob2@nfe.test',
            'role' => User::ROLE_OWNER,
            'password' => Hash::make('SenhaForte123!'),
        ]);

        $payload = [
            'items' => [
                0 => ['action' => 'create', 'qty' => 1, 'cost_price' => '5,00', 'sell_price' => '9,00'],
                1 => ['action' => 'ignore', 'qty' => 0],
                2 => ['action' => 'ignore', 'qty' => 0],
                3 => ['action' => 'ignore', 'qty' => 0],
            ],
        ];

        $this->actingAs($ownerA)->post(route('nfe.preview'), ['xml_file' => $this->fixtureUpload()])->assertRedirect(route('nfe.show'));
        $this->actingAs($ownerA)->get(route('nfe.show'))->assertOk();
        $this->actingAs($ownerA)->post(route('nfe.apply'), $payload)->assertRedirect(route('nfe.history'));

        $this->actingAs($ownerB)->post(route('nfe.preview'), ['xml_file' => $this->fixtureUpload()])->assertRedirect(route('nfe.show'));
        $this->actingAs($ownerB)->get(route('nfe.show'))->assertOk();
        $this->actingAs($ownerB)->post(route('nfe.apply'), $payload)->assertRedirect(route('nfe.history'));

        $this->assertDatabaseCount('nfe_imports', 2);
        $this->assertSame(1, Product::where('store_id', $storeA->id)->count());
        $this->assertSame(1, Product::where('store_id', $storeB->id)->count());
    }
}
