<?php

namespace Tests\Unit;

use App\Domain\Cash\CashCloseCounter;
use App\Domain\Exceptions\DomainException;
use App\Models\SalePayment;
use PHPUnit\Framework\TestCase;

class CashCloseCounterTest extends TestCase
{
    public function test_metodo_nao_informado_usa_o_esperado_e_zera_a_diferenca(): void
    {
        $count = (new CashCloseCounter)->count(
            [SalePayment::METHOD_CASH => 9400, SalePayment::METHOD_PIX => 1000],
            [],
        );

        $this->assertSame(9400, $count->countedByMethod[SalePayment::METHOD_CASH]);
        $this->assertSame(1000, $count->countedByMethod[SalePayment::METHOD_PIX]);
        $this->assertSame(10400, $count->totalExpectedCents);
        $this->assertSame(10400, $count->totalCountedCents);
        $this->assertSame(0, $count->differenceCents());
    }

    public function test_valores_contados_sobrescrevem_o_esperado_e_geram_diferenca(): void
    {
        $count = (new CashCloseCounter)->count(
            [SalePayment::METHOD_CASH => 9400],
            [SalePayment::METHOD_CASH => 9000],
        );

        $this->assertSame(9000, $count->countedByMethod[SalePayment::METHOD_CASH]);
        $this->assertSame(-400, $count->differenceCents());
        $this->assertSame(0, $count->countedByMethod[SalePayment::METHOD_PIX]);
    }

    public function test_valor_contado_negativo_e_rejeitado(): void
    {
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('O valor contado não pode ser negativo.');

        (new CashCloseCounter)->count(
            [SalePayment::METHOD_CASH => 0],
            [SalePayment::METHOD_CASH => -1],
        );
    }
}
