<?php

namespace Database\Seeders;

use App\Domain\Cash\CashRegisterService;
use App\Domain\Sales\SaleService;
use App\Models\Category;
use App\Models\Product;
use App\Models\SalePayment;
use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoStoreSeeder extends Seeder
{
    public function run(): void
    {
        if (Store::where('name', 'Café Horizonte (Exemplo)')->exists()) {
            return;
        }

        $store = Store::create([
            'name' => 'Café Horizonte (Exemplo)',
            'document' => '00.000.000/0001-00',
            'city' => 'Rio de Janeiro',
            'pix_key' => 'exemplo@cafehorizonte.test',
            'pix_merchant_name' => 'CAFE HORIZONTE',
            'receipt_footer' => 'Obrigado pela preferência! Volte sempre.',
            'mei_enabled' => true,
            'mei_annual_limit_cents' => 8100000,
            'blind_close_enabled' => false,
            'cashier_withdrawal_limit_cents' => 30000,
            'onboarding_completed_at' => now(),
        ]);

        $owner = User::create([
            'store_id' => $store->id,
            'name' => 'Marina Costa',
            'email' => 'dono@exemplo.test',
            'role' => User::ROLE_OWNER,
            'password' => Hash::make('SenhaForte123!'),
            'pin_hash' => Hash::make('1234'),
            'is_active' => true,
        ]);

        $manager = User::create([
            'store_id' => $store->id,
            'name' => 'Rafael Lima',
            'email' => 'gerente@exemplo.test',
            'role' => User::ROLE_MANAGER,
            'password' => Hash::make('SenhaForte123!'),
            'pin_hash' => Hash::make('2345'),
            'is_active' => true,
        ]);

        $cashier = User::create([
            'store_id' => $store->id,
            'name' => 'Ana Souza',
            'email' => 'caixa@exemplo.test',
            'role' => User::ROLE_CASHIER,
            'password' => Hash::make('SenhaForte123!'),
            'pin_hash' => Hash::make('3456'),
            'is_active' => true,
        ]);

        $catBebidas = Category::create(['store_id' => $store->id, 'name' => 'Bebidas', 'sort_order' => 1]);
        $catSalgados = Category::create(['store_id' => $store->id, 'name' => 'Salgados', 'sort_order' => 2]);
        $catDoces = Category::create(['store_id' => $store->id, 'name' => 'Doces', 'sort_order' => 3]);
        $catMercearia = Category::create(['store_id' => $store->id, 'name' => 'Mercearia', 'sort_order' => 4]);

        $catalog = [
            [$catBebidas, 'Café coado', '200 ml', 'BEB-01', '7891000000011', 650, 180, 48, 10],
            [$catBebidas, 'Café espresso', 'Duplo', 'BEB-02', '7891000000028', 850, 220, 35, 10],
            [$catBebidas, 'Cappuccino cremoso', '300 ml', 'BEB-03', '7891000000035', 1200, 350, 22, 8],
            [$catBebidas, 'Suco natural de laranja', '350 ml', 'BEB-04', '7891000000042', 1150, 400, 4, 6],
            [$catBebidas, 'Água mineral sem gás', '500 ml', 'BEB-05', '7891000000059', 400, 130, 52, 12],
            [$catSalgados, 'Pão de queijo mineiro', 'Grande', 'SAL-01', '7891000000066', 700, 240, 28, 8],
            [$catSalgados, 'Sanduíche natural de frango', null, 'SAL-02', '7891000000073', 1600, 620, 3, 5],
            [$catSalgados, 'Empada de palmito', null, 'SAL-03', '7891000000080', 950, 350, 15, 5],
            [$catSalgados, 'Croissant manteiga', null, 'SAL-04', '7891000000097', 1100, 410, 12, 4],
            [$catDoces, 'Bolo de cenoura com chocolate', 'Fatia', 'DOC-01', '7891000000103', 990, 320, 14, 5],
            [$catDoces, 'Brigadeiro artesanal', 'Unidade', 'DOC-02', '7891000000110', 450, 140, 30, 10],
            [$catDoces, 'Torta de limão', 'Fatia', 'DOC-03', '7891000000127', 1350, 480, 2, 4],
            [$catMercearia, 'Café em grãos torra média', '250 g', 'MER-01', '7891000000134', 3490, 1900, 11, 3],
            [$catMercearia, 'Mel silvestre puro', '300 g', 'MER-02', '7891000000141', 2800, 1500, 9, 3],
        ];

        $products = [];
        foreach ($catalog as [$cat, $name, $variant, $sku, $barcode, $price, $cost, $qty, $min]) {
            $products[] = Product::create([
                'store_id' => $store->id,
                'category_id' => $cat->id,
                'name' => $name,
                'variant' => $variant,
                'sku' => $sku,
                'barcode' => $barcode,
                'price_cents' => $price,
                'cost_cents' => $cost,
                'unit' => 'un',
                'stock_qty' => $qty,
                'min_stock_qty' => $min,
                'track_stock' => true,
                'is_active' => true,
            ]);
        }

        $cashService = app(CashRegisterService::class);
        $saleService = app(SaleService::class);

        // Turno #1 (ontem) — fechado sem diferença
        $r1 = $cashService->open($store, $owner, 15000, 'Turno de exemplo — ontem');
        $saleService->create($store, $cashier, [
            ['product_id' => $products[0]->id, 'qty' => 2],
            ['product_id' => $products[5]->id, 'qty' => 2],
        ], [['method' => SalePayment::METHOD_PIX, 'amount_cents' => 2700]], soldAt: now()->subDay()->setHour(9));

        $saleService->create($store, $cashier, [
            ['product_id' => $products[12]->id, 'qty' => 1],
            ['product_id' => $products[9]->id, 'qty' => 1],
        ], [
            ['method' => SalePayment::METHOD_CASH, 'amount_cents' => 3000],
            ['method' => SalePayment::METHOD_DEBIT, 'amount_cents' => 1480],
        ], soldAt: now()->subDay()->setHour(14));

        $s1 = $cashService->summarize($r1);
        $cashService->close($r1, $manager, $s1['expected_by_method'], null, 'Fechamento batido sem diferença.');

        // Turno #2 (hoje) — aberto com 3 vendas e 1 suprimento
        $r2 = $cashService->open($store, $owner, 20000, 'Turno da manhã');
        $cashService->recordMovement($r2, $owner, 'supply', 5000, 'Reforço de moedas para troco', 'Cofre');

        $saleService->create($store, $cashier, [
            ['product_id' => $products[2]->id, 'qty' => 1],
            ['product_id' => $products[8]->id, 'qty' => 1],
        ], [['method' => SalePayment::METHOD_PIX, 'amount_cents' => 2300]], customerName: 'Cliente balcão');

        $saleService->create($store, $cashier, [
            ['product_id' => $products[0]->id, 'qty' => 2],
            ['product_id' => $products[6]->id, 'qty' => 1],
        ], [['method' => SalePayment::METHOD_CASH, 'amount_cents' => 3000]]);

        $saleService->create($store, $manager, [
            ['product_id' => $products[13]->id, 'qty' => 1],
            ['product_id' => $products[10]->id, 'qty' => 2],
        ], [['method' => SalePayment::METHOD_CREDIT, 'amount_cents' => 3700]]);
    }
}
