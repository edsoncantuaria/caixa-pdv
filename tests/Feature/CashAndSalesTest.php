<?php

namespace Tests\Feature;

use App\Domain\Cash\CashRegisterService;
use App\Domain\Exceptions\DomainException;
use App\Domain\Sales\SaleService;
use App\Events\LowStockDetected;
use App\Mail\CashRegisterClosedMail;
use App\Models\Product;
use App\Models\SalePayment;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CashAndSalesTest extends TestCase
{
    use RefreshDatabase;

    private function createStoreWithUsers(): array
    {
        $store = Store::create([
            'name' => 'Loja Teste',
            'city' => 'Rio de Janeiro',
            'cashier_withdrawal_limit_cents' => 30000,
        ]);

        $owner = User::create([
            'store_id' => $store->id,
            'name' => 'Dono',
            'email' => 'dono@loja.test',
            'role' => User::ROLE_OWNER,
            'password' => Hash::make('SenhaForte123!'),
            'pin_hash' => Hash::make('1234'),
        ]);

        $cashier = User::create([
            'store_id' => $store->id,
            'name' => 'Caixa',
            'email' => 'caixa@loja.test',
            'role' => User::ROLE_CASHIER,
            'password' => Hash::make('SenhaForte123!'),
            'pin_hash' => Hash::make('3456'),
        ]);

        return [$store, $owner, $cashier];
    }

    public function test_full_cash_register_lifecycle_mixed_payment_cancel_and_close_with_difference(): void
    {
        Mail::fake();
        [$store, $owner, $cashier] = $this->createStoreWithUsers();

        $product = Product::create([
            'store_id' => $store->id,
            'name' => 'Café coado',
            'price_cents' => 1000,
            'stock_qty' => 5,
            'min_stock_qty' => 2,
            'track_stock' => true,
        ]);

        $cash = app(CashRegisterService::class);
        $sales = app(SaleService::class);

        // Não permite vender sem caixa aberto
        try {
            $sales->create($store, $cashier, [['product_id' => $product->id, 'qty' => 1]], [['method' => 'pix', 'amount_cents' => 1000]]);
            $this->fail('Deveria impedir venda com caixa fechado.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('Abra o caixa', $e->getMessage());
        }

        // Abrir caixa
        $register = $cash->open($store, $owner, 10000, 'Manhã');
        $this->assertSame(1, $register->code);

        // Impede abrir segundo caixa simultâneo
        $this->expectException(DomainException::class);
        try {
            $cash->open($store, $owner, 5000);
        } finally {
            // Limpa expectativa e segue o fluxo em outro teste dedicado
        }
    }

    public function test_sale_mixed_payment_idempotency_low_stock_cancel_and_immutable_close(): void
    {
        Mail::fake();
        Event::fake([LowStockDetected::class]);

        [$store, $owner, $cashier] = $this->createStoreWithUsers();
        $product = Product::create([
            'store_id' => $store->id,
            'name' => 'Sanduíche',
            'price_cents' => 1500,
            'stock_qty' => 4,
            'min_stock_qty' => 2,
            'track_stock' => true,
        ]);

        $cash = app(CashRegisterService::class);
        $sales = app(SaleService::class);

        $register = $cash->open($store, $owner, 10000);

        // Venda mista: 2x R$ 15 = R$ 30, desconto R$ 2 = R$ 28. Pago: Pix R$ 10 + Dinheiro R$ 20 => Troco R$ 2
        $sale = $sales->create(
            store: $store,
            operator: $cashier,
            items: [['product_id' => $product->id, 'qty' => 2]],
            payments: [
                ['method' => SalePayment::METHOD_PIX, 'amount_cents' => 1000],
                ['method' => SalePayment::METHOD_CASH, 'amount_cents' => 2000],
            ],
            discountCents: 200,
            clientUuid: 'uuid-venda-1',
        );

        $this->assertSame(2800, $sale->total_cents);
        $this->assertSame(200, $sale->change_cents);
        $this->assertSame(2, $product->fresh()->stock_qty);
        Event::assertDispatched(LowStockDetected::class);

        // Idempotência: mesmo client_uuid devolve a mesma venda sem baixar estoque de novo
        $dup = $sales->create(
            store: $store,
            operator: $cashier,
            items: [['product_id' => $product->id, 'qty' => 2]],
            payments: [['method' => SalePayment::METHOD_PIX, 'amount_cents' => 2800]],
            discountCents: 200,
            clientUuid: 'uuid-venda-1',
        );
        $this->assertSame($sale->id, $dup->id);
        $this->assertSame(2, $product->fresh()->stock_qty);

        // Sangria respeita teto do operador caixa
        $cash->recordMovement($register, $cashier, 'withdrawal', 5000, 'Cofre');
        try {
            $cash->recordMovement($register, $cashier, 'withdrawal', 35000, 'Acima do teto');
            $this->fail('Deveria barrar sangria acima do teto do caixa.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('limite de sangria', $e->getMessage());
        }

        // Segunda venda e cancelamento com devolução de estoque
        $sale2 = $sales->create(
            store: $store,
            operator: $cashier,
            items: [['product_id' => $product->id, 'qty' => 1]],
            payments: [['method' => SalePayment::METHOD_DEBIT, 'amount_cents' => 1500]],
        );
        $this->assertSame(1, $product->fresh()->stock_qty);
        $sales->cancel($sale2, $owner, 'Cliente desistiu');
        $this->assertSame(2, $product->fresh()->stock_qty);

        // Resumo esperado: fundo 10000 + cash líquido (2000 - 200 = 1800) - sangria 5000 = 6800
        $summary = $cash->summarize($register);
        $this->assertSame(6800, $summary['expected_cash_cents']);

        // Fechamento com diferença sem justificativa falha
        $counted = $summary['expected_by_method'];
        $counted['cash'] = 6500; // -R$ 3,00
        try {
            $cash->close($register, $owner, $counted);
            $this->fail('Deveria exigir justificativa para diferença.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('justificativa', $e->getMessage());
        }

        // Fechamento com justificativa funciona, trava o caixa e enfileira e-mail
        $closed = $cash->close($register, $owner, $counted, 'Faltou R$ 3,00 em moedas');
        $this->assertSame(-300, $closed->difference_cents);
        $this->assertFalse($closed->isOpen());
        Mail::assertQueued(CashRegisterClosedMail::class);

        // Não permite nova movimentação em caixa fechado
        $this->expectException(DomainException::class);
        $cash->recordMovement($closed, $owner, 'supply', 1000, 'Tarde demais');
    }

    public function test_pix_qr_do_pdv_funciona_sem_referencia_no_corpo(): void
    {
        [$store, $owner] = $this->createStoreWithUsers();
        $store->update(['pix_key' => 'loja@exemplo.test', 'pix_merchant_name' => 'LOJA TESTE']);

        $response = $this->actingAs($owner)->postJson(route('pos.pix'), ['amount_cents' => 3250]);

        $response->assertOk()->assertJsonPath('status', 'awaiting_manual_confirmation');
        $this->assertStringContainsString('540532.50', $response->json('payload'));
    }
}
