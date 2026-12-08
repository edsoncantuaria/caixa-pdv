<?php

namespace Tests\Feature;

use App\Domain\Cash\CashRegisterService;
use App\Domain\Exceptions\DomainException;
use App\Domain\Reports\SalesReportBuilder;
use App\Domain\Sales\InstallmentService;
use App\Domain\Sales\SaleService;
use App\Domain\Sales\SaleWriteOffService;
use App\Drivers\Contracts\PrinterDriver;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleInstallment;
use App\Models\SalePayment;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InstallmentsAndReceivablesTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{0: Store, 1: User, 2: Product} */
    private function seedStoreAndProduct(int $priceCents = 10000): array
    {
        $store = Store::create([
            'name' => 'Loja Teste',
            'city' => 'Rio de Janeiro',
            'onboarding_completed_at' => now(),
        ]);

        $owner = User::create([
            'store_id' => $store->id,
            'name' => 'Dono Teste',
            'email' => 'dono@teste.local',
            'role' => User::ROLE_OWNER,
            'password' => bcrypt('Senha123!'),
            'is_active' => true,
        ]);

        $product = Product::create([
            'store_id' => $store->id,
            'name' => 'Kit Café Especial',
            'price_cents' => $priceCents,
            'stock_qty' => 20,
            'min_stock_qty' => 2,
            'track_stock' => true,
            'is_active' => true,
        ]);

        app(CashRegisterService::class)->open($store, $owner, 10000);

        return [$store, $owner, $product];
    }

    public function test_credit_card_installments_record_schedule_with_remainder_in_first(): void
    {
        [$store, $owner, $product] = $this->seedStoreAndProduct(10000);

        $sale = app(SaleService::class)->create(
            store: $store,
            operator: $owner,
            items: [['product_id' => $product->id, 'qty' => 1]],
            payments: [['method' => SalePayment::METHOD_CREDIT, 'amount_cents' => 10000, 'installments' => 3]],
        );

        $this->assertSame(Sale::STATUS_COMPLETED, $sale->status);
        $this->assertSame(0, $sale->balance_cents);

        $payment = $sale->payments->first();
        $this->assertNotNull($payment);
        $this->assertSame(3, $payment->installments);
        $this->assertStringContainsString('Crédito 3x de R$', $payment->displayLabel());
        $this->assertStringContainsString('33,34', $payment->displayLabel());

        $cardInstallments = $sale->installments()->where('kind', SaleInstallment::KIND_CREDIT_CARD)->get();
        $this->assertCount(3, $cardInstallments);
        $this->assertSame([3334, 3333, 3333], $cardInstallments->pluck('amount_cents')->all());

        $cash = app(CashRegisterService::class);
        $summary = $cash->summarize($cash->activeForStore($store));
        $this->assertSame(10000, $summary['sales_by_method'][SalePayment::METHOD_CREDIT]);
    }

    public function test_partial_sale_and_fiado_require_customer_and_do_not_inflate_cash_register(): void
    {
        [$store, $owner, $product] = $this->seedStoreAndProduct(10000);
        $sales = app(SaleService::class);
        $cash = app(CashRegisterService::class);

        // Sem nome de cliente deve falhar
        try {
            $sales->create(
                store: $store,
                operator: $owner,
                items: [['product_id' => $product->id, 'qty' => 1]],
                payments: [['method' => SalePayment::METHOD_CASH, 'amount_cents' => 4000]],
                receivables: [
                    ['amount_cents' => 3000, 'due_date' => now()->addDays(30)->format('Y-m-d')],
                    ['amount_cents' => 3000, 'due_date' => now()->addDays(60)->format('Y-m-d')],
                ],
            );
            $this->fail('Deveria exigir nome do cliente para venda parcial.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('nome do cliente', mb_strtolower($e->getMessage()));
        }

        // Entrada 40,00 em dinheiro + resto 60,00 em 2x
        $partial = $sales->create(
            store: $store,
            operator: $owner,
            items: [['product_id' => $product->id, 'qty' => 1]],
            payments: [['method' => SalePayment::METHOD_CASH, 'amount_cents' => 4000]],
            customerName: 'Maria Silva',
            receivables: [
                ['amount_cents' => 3000, 'due_date' => now()->addDays(30)->format('Y-m-d')],
                ['amount_cents' => 3000, 'due_date' => now()->addDays(60)->format('Y-m-d')],
            ],
        );

        $this->assertSame(Sale::STATUS_PARTIAL, $partial->status);
        $this->assertSame(4000, $partial->paid_cents);
        $this->assertSame(6000, $partial->balance_cents);
        $this->assertCount(2, $partial->receivables);

        // Fiado (entrada zero)
        $fiado = $sales->create(
            store: $store,
            operator: $owner,
            items: [['product_id' => $product->id, 'qty' => 1]],
            payments: [],
            customerName: 'João Pedro',
            receivables: [
                ['amount_cents' => 10000, 'due_date' => now()->addDays(30)->format('Y-m-d')],
            ],
        );

        $this->assertSame(Sale::STATUS_PARTIAL, $fiado->status);
        $this->assertSame(0, $fiado->paid_cents);
        $this->assertSame(10000, $fiado->balance_cents);

        // Caixa conta apenas o efetivamente recebido (R$ 40,00) + fundo (R$ 100,00)
        $register = $cash->activeForStore($store);
        $summary = $cash->summarize($register);
        $this->assertSame(20000, $summary['gross_sales_cents']);
        $this->assertSame(4000, $summary['received_total_cents']);
        $this->assertSame(14000, $summary['expected_cash_cents']);
        $this->assertSame(2, $summary['partial_sales_count']);
        $this->assertSame(16000, $summary['partial_balance_cents']);
    }

    public function test_settling_installments_in_later_shift_credits_settlement_shift_and_completes_sale(): void
    {
        [$store, $owner, $product] = $this->seedStoreAndProduct(10000);
        $sales = app(SaleService::class);
        $cash = app(CashRegisterService::class);
        $installments = app(InstallmentService::class);

        $partial = $sales->create(
            store: $store,
            operator: $owner,
            items: [['product_id' => $product->id, 'qty' => 1]],
            payments: [['method' => SalePayment::METHOD_CASH, 'amount_cents' => 4000]],
            customerName: 'Carlos Souza',
            receivables: [
                ['amount_cents' => 3000, 'due_date' => now()->addDays(30)->format('Y-m-d')],
                ['amount_cents' => 3000, 'due_date' => now()->addDays(60)->format('Y-m-d')],
            ],
        );

        // Fecha Turno #1 batido (10000 fundo + 4000 entrada)
        $shift1 = $cash->activeForStore($store);
        $shift1Summary = $cash->summarize($shift1);
        $closedShift1 = $cash->close($shift1, $owner, $shift1Summary['expected_by_method']);
        $this->assertSame(14000, $closedShift1->expected_cash_cents);

        // Abre Turno #2 com fundo 5000
        $shift2 = $cash->open($store, $owner, 5000);

        $parcels = $partial->receivables()->get();
        $first = $installments->settle($parcels[0], $owner, SalePayment::METHOD_PIX);
        $this->assertTrue($first->isPaid());
        $this->assertSame($shift2->id, $first->paid_cash_register_id);

        $partial->refresh();
        $this->assertSame(Sale::STATUS_PARTIAL, $partial->status);
        $this->assertSame(7000, $partial->paid_cents);
        $this->assertSame(3000, $partial->balance_cents);

        // Baixa da última parcela em dinheiro quita a venda
        $second = $installments->settle($parcels[1], $owner, SalePayment::METHOD_CASH);
        $this->assertTrue($second->isPaid());

        $partial->refresh();
        $this->assertSame(Sale::STATUS_COMPLETED, $partial->status);
        $this->assertSame(10000, $partial->paid_cents);
        $this->assertSame(0, $partial->balance_cents);

        // Turno #2 recebeu 3000 Pix + 3000 Dinheiro (esperado gaveta = 5000 + 3000 = 8000)
        $shift2Summary = $cash->summarize($shift2);
        $this->assertSame(3000, $shift2Summary['sales_by_method'][SalePayment::METHOD_PIX]);
        $this->assertSame(3000, $shift2Summary['sales_by_method'][SalePayment::METHOD_CASH]);
        $this->assertSame(6000, $shift2Summary['installment_receipts_cents']);
        $this->assertSame(8000, $shift2Summary['expected_cash_cents']);

        // Turno #1 não foi alterado
        $shift1Recalc = $cash->summarize($closedShift1);
        $this->assertSame(14000, $shift1Recalc['expected_cash_cents']);

        // Relatório separa vendido, recebido e a receber
        $report = app(SalesReportBuilder::class)->build($store, now()->startOfDay(), now()->endOfDay());
        $this->assertSame(10000, $report['revenue_cents']);
        $this->assertSame(10000, $report['received_cents']);
        $this->assertSame(0, $report['receivable_open_cents']);
    }

    public function test_cancellation_of_partial_sale_allows_before_settlement_and_blocks_after(): void
    {
        [$store, $owner, $product] = $this->seedStoreAndProduct(10000);
        $sales = app(SaleService::class);
        $installments = app(InstallmentService::class);

        // Caso A: sem parcela baixada -> permite cancelar, estorna estoque e cancela parcelas
        $saleA = $sales->create(
            store: $store,
            operator: $owner,
            items: [['product_id' => $product->id, 'qty' => 2]],
            payments: [['method' => SalePayment::METHOD_CASH, 'amount_cents' => 5000]],
            customerName: 'Cliente A',
            receivables: [['amount_cents' => 15000, 'due_date' => now()->addDays(30)->format('Y-m-d')]],
        );

        $this->assertSame(18, $product->fresh()->stock_qty);
        $sales->cancel($saleA, $owner, 'Cliente desistiu');

        $this->assertSame(20, $product->fresh()->stock_qty);
        $this->assertSame(Sale::STATUS_CANCELLED, $saleA->fresh()->status);
        $this->assertSame(SaleInstallment::STATUS_CANCELLED, $saleA->receivables()->first()->status);

        // Caso B: com parcela já baixada -> bloqueia com orientação clara
        $saleB = $sales->create(
            store: $store,
            operator: $owner,
            items: [['product_id' => $product->id, 'qty' => 1]],
            payments: [],
            customerName: 'Cliente B',
            receivables: [
                ['amount_cents' => 5000, 'due_date' => now()->addDays(30)->format('Y-m-d')],
                ['amount_cents' => 5000, 'due_date' => now()->addDays(60)->format('Y-m-d')],
            ],
        );

        $installments->settle($saleB->receivables()->first(), $owner, SalePayment::METHOD_PIX);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('sangria');
        $sales->cancel($saleB, $owner, 'Tentativa após baixa');
    }

    public function test_offline_sync_preserves_installments_and_rejects_inconsistent_partial_sales(): void
    {
        [$store, $owner, $product] = $this->seedStoreAndProduct(10000);

        $response = $this->actingAs($owner)->postJson(route('pos.sync'), [
            'sales' => [
                [
                    'client_uuid' => 'offline-partial-ok',
                    'customer_name' => 'Cliente Offline',
                    'items' => [['product_id' => $product->id, 'qty' => 1]],
                    'payments' => [['method' => 'pix', 'amount_cents' => 4000]],
                    'receivables' => [
                        ['amount_cents' => 6000, 'due_date' => now()->addDays(30)->format('Y-m-d')],
                    ],
                ],
                [
                    'client_uuid' => 'offline-partial-missing-receivables',
                    'customer_name' => 'Cliente Incompleto',
                    'items' => [['product_id' => $product->id, 'qty' => 1]],
                    'payments' => [['method' => 'pix', 'amount_cents' => 4000]],
                ],
                [
                    'client_uuid' => 'offline-credit-3x',
                    'items' => [['product_id' => $product->id, 'qty' => 1]],
                    'payments' => [['method' => 'credit', 'amount_cents' => 10000, 'installments' => 3]],
                ],
            ],
        ]);

        $response->assertOk();
        $results = collect($response->json('results'))->keyBy('client_uuid');

        $this->assertSame('synced', $results['offline-partial-ok']['status']);
        $this->assertSame('error', $results['offline-partial-missing-receivables']['status']);
        $this->assertSame('synced', $results['offline-credit-3x']['status']);

        $syncedPartial = Sale::where('client_uuid', 'offline-partial-ok')->firstOrFail();
        $this->assertSame(Sale::STATUS_PARTIAL, $syncedPartial->status);
        $this->assertSame(6000, $syncedPartial->balance_cents);
        $this->assertCount(1, $syncedPartial->receivables);

        $syncedCredit = Sale::where('client_uuid', 'offline-credit-3x')->firstOrFail();
        $this->assertSame(3, $syncedCredit->payments->first()->installments);
        $this->assertCount(3, $syncedCredit->installments()->where('kind', SaleInstallment::KIND_CREDIT_CARD)->get());
    }

    public function test_validation_rejects_credit_installments_out_of_range_and_non_cash_change(): void
    {
        [$store, $owner, $product] = $this->seedStoreAndProduct(10000);

        $this->actingAs($owner)
            ->postJson(route('pos.checkout'), [
                'items' => [['product_id' => $product->id, 'qty' => 1]],
                'payments' => [['method' => 'credit', 'amount_cents' => 12000, 'installments' => 2]],
            ])
            ->assertStatus(422);

        $this->actingAs($owner)
            ->postJson(route('pos.checkout'), [
                'items' => [['product_id' => $product->id, 'qty' => 1]],
                'payments' => [['method' => 'credit', 'amount_cents' => 10000, 'installments' => 15]],
            ])
            ->assertStatus(422);
    }

    public function test_escpos_receipt_shows_balance_schedule_and_ignores_settlements_as_sale_payments(): void
    {
        [$store, $owner, $product] = $this->seedStoreAndProduct(10000);

        $sale = app(SaleService::class)->create(
            store: $store,
            operator: $owner,
            items: [['product_id' => $product->id, 'qty' => 1]],
            payments: [['method' => SalePayment::METHOD_PIX, 'amount_cents' => 4000]],
            customerName: 'Ana Souza',
            receivables: [
                ['amount_cents' => 3000, 'due_date' => now()->addDays(30)->toDateString()],
                ['amount_cents' => 3000, 'due_date' => now()->addDays(60)->toDateString()],
            ],
        );
        app(InstallmentService::class)->settle($sale->receivables()->firstOrFail(), $owner, SalePayment::METHOD_CASH);

        $text = app(PrinterDriver::class)->formatReceipt($sale->fresh(), 58)['preview_text'];

        $this->assertStringContainsString('RESTO A PAGAR', $text);
        $this->assertStringContainsString('1/2', $text);
        $this->assertStringContainsString('2/2', $text);
        $this->assertStringContainsString('PARCIAL', $text);
        $this->assertStringNotContainsString('Dinheiro', $text);
    }

    public function test_settlement_and_sale_receipts_render_in_thermal_pdf_and_public_views(): void
    {
        [$store, $owner, $product] = $this->seedStoreAndProduct(10000);

        $sale = app(SaleService::class)->create(
            store: $store,
            operator: $owner,
            items: [['product_id' => $product->id, 'qty' => 1]],
            payments: [],
            customerName: 'Ana Souza',
            receivables: [['amount_cents' => 10000, 'due_date' => now()->addDays(30)->toDateString()]],
        );
        $installment = app(InstallmentService::class)->settle($sale->receivables()->firstOrFail(), $owner, SalePayment::METHOD_PIX);

        $this->actingAs($owner);
        $this->get(route('receivables.receipt.thermal', $installment))->assertOk()->assertSee('Ana Souza');
        $this->get(route('receivables.receipt.pdf', $installment))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->get(route('receipts.thermal', $sale))->assertOk()->assertSee('PARCELAS A RECEBER');
        $this->get(route('receipts.pdf', $sale))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->get(route('receipts.public', $sale->public_token))->assertOk()->assertSee('Ana Souza');
    }

    public function test_write_off_closes_remaining_balance_with_audit_and_keeps_history(): void
    {
        [$store, $owner, $product] = $this->seedStoreAndProduct(9000);
        $due = now()->addDays(30)->toDateString();
        $sale = app(SaleService::class)->create(
            store: $store,
            operator: $owner,
            items: [['product_id' => $product->id, 'qty' => 1]],
            payments: [],
            customerName: 'Ana Souza',
            receivables: array_fill(0, 3, ['amount_cents' => 3000, 'due_date' => $due]),
        );
        $writeOffs = app(SaleWriteOffService::class);
        $cash = app(CashRegisterService::class);

        // Sem nenhuma baixa ainda dá para cancelar: perda não se aplica.
        $this->actingAs($owner)
            ->post(route('receivables.write-off', $sale), ['write_off_reason' => 'Sumiu'])
            ->assertSessionHasErrors('write_off');

        [$first, $second] = $sale->receivables()->get()->all();
        app(InstallmentService::class)->settle($first, $owner, SalePayment::METHOD_CASH);
        $before = $cash->summarize($cash->activeForStore($store));

        $this->post(route('receivables.write-off', $sale), ['write_off_reason' => '  '])
            ->assertSessionHasErrors('write_off_reason');

        $cashier = User::create([
            'store_id' => $store->id, 'name' => 'Caixa', 'email' => 'caixa@teste.local',
            'role' => User::ROLE_CASHIER, 'password' => bcrypt('Senha123!'), 'is_active' => true,
        ]);
        $this->actingAs($cashier)
            ->post(route('receivables.write-off', $sale), ['write_off_reason' => 'Sumiu'])
            ->assertForbidden();

        $this->actingAs($owner)
            ->post(route('receivables.write-off', $sale), ['write_off_reason' => 'Cliente mudou de cidade'])
            ->assertRedirect(route('receivables.index', ['status' => 'lost']));

        $sale->refresh();
        $this->assertSame(Sale::STATUS_WRITTEN_OFF, $sale->status);
        $this->assertSame(0, $sale->balance_cents);
        $this->assertSame(6000, $sale->written_off_cents);
        $this->assertSame($owner->id, $sale->written_off_by);
        $this->assertSame(
            [SaleInstallment::STATUS_PAID, SaleInstallment::STATUS_WRITTEN_OFF, SaleInstallment::STATUS_WRITTEN_OFF],
            $sale->receivables()->pluck('status')->all(),
        );
        $this->assertDatabaseHas('audit_logs', ['action' => 'sale.written_off', 'subject_id' => $sale->id]);

        $after = $cash->summarize($cash->activeForStore($store));
        $this->assertSame($before['sales_by_method'], $after['sales_by_method']);
        $this->assertSame(1, $after['sales_count']);

        $report = app(SalesReportBuilder::class)->build($store, now()->startOfDay(), now()->endOfDay());
        $this->assertSame(9000, $report['revenue_cents']);
        $this->assertSame(3000, $report['received_cents']);
        $this->assertSame(6000, $report['written_off_cents']);
        $this->assertSame(0, $report['receivable_open_cents']);

        $this->get(route('sales.index', ['status' => 'written_off']))->assertOk()->assertSee($sale->formattedCode());
        $this->get(route('receipts.thermal', $sale))->assertOk()->assertSee('BAIXADO COMO PERDA');
        $this->get(route('receipts.public', $sale->public_token))->assertOk()->assertDontSee('Cliente mudou de cidade');
        $this->assertStringContainsString('PERDA', app(PrinterDriver::class)->formatReceipt($sale->fresh())['preview_text']);

        $this->assertThrows(
            fn () => app(InstallmentService::class)->settle($second->fresh(), $owner, SalePayment::METHOD_PIX),
            DomainException::class,
        );
        $this->assertThrows(fn () => app(SaleService::class)->cancel($sale, $owner, 'Teste'), DomainException::class);
        $this->assertThrows(fn () => $writeOffs->writeOff($sale, $owner, 'De novo'), DomainException::class);
    }

    public function test_write_off_is_allowed_without_any_settlement_once_the_sale_register_closes(): void
    {
        [$store, $owner, $product] = $this->seedStoreAndProduct(5000);
        $sales = app(SaleService::class);
        $cash = app(CashRegisterService::class);
        $due = now()->addDays(30)->toDateString();
        $sell = fn (array $payments, int $balance): Sale => $sales->create(
            store: $store,
            operator: $owner,
            items: [['product_id' => $product->id, 'qty' => 1]],
            payments: $payments,
            customerName: 'Ana Souza',
            receivables: [['amount_cents' => $balance, 'due_date' => $due]],
        );
        $fiado = $sell([], 5000);
        $downPayment = $sell([['method' => SalePayment::METHOD_PIX, 'amount_cents' => 2000]], 3000);
        $writeOffs = app(SaleWriteOffService::class);

        // Caixa da venda ainda aberto: o caminho é cancelar.
        $this->assertThrows(fn () => $writeOffs->writeOff($fiado, $owner, 'Sumiu'), DomainException::class);

        $register = $cash->activeForStore($store);
        $cash->close($register, $owner, $cash->summarize($register)['expected_by_method']);
        $this->assertThrows(fn () => $sales->cancel($fiado, $owner, 'Sumiu'), DomainException::class);

        $this->actingAs($owner)->get(route('receivables.index'))->assertSee('write-off-btn-', false);
        foreach ([$fiado, $downPayment] as $sale) {
            $this->post(route('receivables.write-off', $sale), ['write_off_reason' => 'Não localizado'])
                ->assertRedirect(route('receivables.index', ['status' => 'lost']));
        }

        $this->assertSame(Sale::STATUS_WRITTEN_OFF, $fiado->fresh()->status);
        $this->assertSame(5000, $fiado->fresh()->written_off_cents);
        $this->assertSame(3000, $downPayment->fresh()->written_off_cents);
        $this->assertDatabaseHas('audit_logs', ['action' => 'sale.written_off', 'subject_id' => $fiado->id]);

        $report = app(SalesReportBuilder::class)->build($store, now()->startOfDay(), now()->endOfDay());
        $this->assertSame(10000, $report['revenue_cents']);
        $this->assertSame(2000, $report['received_cents']);
        $this->assertSame(8000, $report['written_off_cents']);
    }
}
