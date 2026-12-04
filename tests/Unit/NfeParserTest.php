<?php

namespace Tests\Unit;

use App\Domain\Exceptions\DomainException;
use App\Domain\Nfe\Nfe;
use App\Domain\Nfe\NfeParser;
use App\Domain\Nfe\NfeTotals;
use App\Domain\Nfe\NfeValidationReport;
use App\Domain\Nfe\NfeValidator;
use PHPUnit\Framework\TestCase;

class NfeParserTest extends TestCase
{
    private function parser(): NfeParser
    {
        return new NfeParser;
    }

    private function fixture(string $name): string
    {
        $path = dirname(__DIR__, 2).'/database/fixtures/nfe/'.$name;
        $content = file_get_contents($path);
        $this->assertIsString($content, "Fixture {$name} não encontrada.");

        return $content;
    }

    public function test_parseia_nfe_com_envelope_nfeproc(): void
    {
        $nfe = $this->parser()->parse($this->fixture('nfe-exemplo.xml'));

        $this->assertSame('35260312345678000199550010000012341000012348', $nfe->accessKey);
        $this->assertSame('1234', $nfe->number);
        $this->assertSame('1', $nfe->series);
        $this->assertSame('55', $nfe->model);
        $this->assertSame('COMPRA PARA REVENDA', $nfe->nature);
        $this->assertSame('135260000000001', $nfe->protocol);
        $this->assertSame('DISTRIBUIDORA EXEMPLO LTDA', $nfe->issuer->name);
        $this->assertSame('12345678000199', $nfe->issuer->cnpj);
        $this->assertSame('LOJA EXEMPLO LTDA', $nfe->recipient?->name);
        $this->assertCount(4, $nfe->items);
        $this->assertSame(19450, $nfe->totals->productsCents);
        $this->assertSame(500, $nfe->totals->discountCents);
        $this->assertSame(18950, $nfe->totals->totalCents);
    }

    public function test_parseia_nfce_sem_envelope_nfeproc(): void
    {
        $nfe = $this->parser()->parse($this->fixture('nfce-exemplo.xml'));

        $this->assertSame('65', $nfe->model);
        $this->assertTrue($nfe->isNfce());
        $this->assertSame('456', $nfe->number);
        $this->assertSame('FORNECEDOR NFC EXEMPLO LTDA', $nfe->issuer->name);
        $this->assertNull($nfe->recipient);
        $this->assertCount(2, $nfe->items);
        $this->assertSame(2490, $nfe->totals->totalCents);
    }

    public function test_trata_sem_gtin_como_barra_ausente(): void
    {
        $nfe = $this->parser()->parse($this->fixture('nfe-exemplo.xml'));

        $this->assertSame('7891000000011', $nfe->items[0]->barcode);
        $this->assertNull($nfe->items[1]->barcode);
        $this->assertNull($nfe->items[2]->barcode);
    }

    public function test_rejeita_doctype(): void
    {
        $xml = '<?xml version="1.0"?><!DOCTYPE foo [<!ENTITY xxe SYSTEM "file:///etc/passwd">]><nfeProc xmlns="http://www.portalfiscal.inf.br/nfe"><NFe><infNFe Id="NFe1"></infNFe></NFe></nfeProc>';

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('DOCTYPE');

        $this->parser()->parse($xml);
    }

    public function test_rejeita_xml_truncado_com_mensagem_clara(): void
    {
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('não é um XML de NF-e válido');

        $this->parser()->parse($this->fixture('nfe-invalida.xml'));
    }

    public function test_rejeita_arquivo_maior_que_1mb(): void
    {
        $xml = str_repeat('<a/>', 300000);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('maior que 1 MB');

        $this->parser()->parse($xml);
    }

    public function test_validador_aceita_chave_com_dv_correto(): void
    {
        $nfe = $this->parser()->parse($this->fixture('nfe-exemplo.xml'));
        $report = (new NfeValidator)->validate($nfe, null);

        $this->assertTrue($report->isValid());
        $this->assertSame([], $report->errors);
    }

    public function test_validador_detecta_dv_errado(): void
    {
        $nfe = $this->parser()->parse($this->fixture('nfe-exemplo.xml'));
        $wrong = substr($nfe->accessKey, 0, 43).'0';
        // Garante que é realmente errado
        $this->assertNotSame($nfe->accessKey, $wrong);

        $validator = new NfeValidator;
        $report = new NfeValidationReport;
        $validator->validateAccessKey($wrong, $report);

        $this->assertFalse($report->isValid());
        $this->assertStringContainsString('dígito verificador inválido', $report->errors[0]);
    }

    public function test_validador_aponta_soma_divergente_como_aviso(): void
    {
        $nfe = $this->parser()->parse($this->fixture('nfe-exemplo.xml'));
        $tampered = new Nfe(
            accessKey: $nfe->accessKey,
            number: $nfe->number,
            series: $nfe->series,
            model: $nfe->model,
            issuedAt: $nfe->issuedAt,
            nature: $nfe->nature,
            protocol: $nfe->protocol,
            issuer: $nfe->issuer,
            recipient: $nfe->recipient,
            items: $nfe->items,
            totals: new NfeTotals(
                productsCents: 99999,
                discountCents: $nfe->totals->discountCents,
                freightCents: $nfe->totals->freightCents,
                icmsCents: $nfe->totals->icmsCents,
                stCents: $nfe->totals->stCents,
                ipiCents: $nfe->totals->ipiCents,
                totalCents: $nfe->totals->totalCents,
            ),
        );

        $report = (new NfeValidator)->validate($tampered, null);

        $this->assertTrue($report->isValid());
        $this->assertNotEmpty($report->warnings);
        $this->assertStringContainsString('soma dos itens', $report->warnings[0]);
    }

    public function test_validador_avisa_quantidade_fracionada(): void
    {
        $nfe = $this->parser()->parse($this->fixture('nfe-exemplo.xml'));
        $report = (new NfeValidator)->validate($nfe, null);

        $this->assertTrue($report->isValid());
        $this->assertNotEmpty($report->warnings);
        $hasFractional = false;
        foreach ($report->warnings as $warning) {
            if (str_contains($warning, 'fracionada')) {
                $hasFractional = true;
                break;
            }
        }
        $this->assertTrue($hasFractional);
    }

    public function test_validador_rejeita_chave_com_tamanho_errado(): void
    {
        $validator = new NfeValidator;
        $report = new NfeValidationReport;
        $validator->validateAccessKey('123', $report);

        $this->assertFalse($report->isValid());
        $this->assertStringContainsString('44 dígitos', $report->errors[0]);
    }
}
