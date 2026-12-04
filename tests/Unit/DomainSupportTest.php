<?php

namespace Tests\Unit;

use App\Domain\Support\Money;
use App\Domain\Support\PixBrCode;
use App\Domain\Support\Totp;
use App\Drivers\Erp\NullErpConnector;
use App\Drivers\Fiscal\NullFiscalEmitter;
use App\Drivers\Printer\EscPosDriver;
use App\Drivers\Printer\FakePrinterDriver;
use App\Models\Product;
use App\Models\Sale;
use PHPUnit\Framework\TestCase;

class DomainSupportTest extends TestCase
{
    public function test_money_formats_and_parses_brl_cents(): void
    {
        $this->assertSame('R$ 0,00', Money::format(0));
        $this->assertSame('R$ 1.234,56', Money::format(123456));
        $this->assertSame('-R$ 5,10', Money::format(-510));
        $this->assertSame(1290, Money::parseToCents('12,90'));
        $this->assertSame(150000, Money::parseToCents('R$ 1.500,00'));
        $this->assertSame(4550, Money::parseToCents('45.50'));
    }

    public function test_pix_brcode_crc16_matches_standard_vector_and_generates_svg(): void
    {
        // Vetor padrão CRC16-CCITT (0x1021, init 0xFFFF): "123456789" => 29B1
        $this->assertSame('29B1', PixBrCode::crc16('123456789'));

        $payload = PixBrCode::generate('exemplo@loja.test', 'Cafe Horizonte', 'Rio de Janeiro', 2550, 'REC12');
        $this->assertStringStartsWith('000201', $payload);
        $this->assertStringContainsString('br.gov.bcb.pix', $payload);
        $this->assertStringContainsString('540525.50', $payload);
        $this->assertStringContainsString('REC12', $payload);
        $this->assertSame(PixBrCode::crc16(substr($payload, 0, -4)), substr($payload, -4));

        $svg = PixBrCode::toSvg($payload);
        $this->assertStringContainsString('<svg', $svg);
    }

    public function test_totp_generates_and_verifies_six_digit_code(): void
    {
        $secret = Totp::generateSecret();
        $ts = 1764840000;
        $code = Totp::code($secret, $ts);

        $this->assertSame(6, strlen($code));
        $this->assertTrue(Totp::verify($secret, $code, 1, $ts));
        $this->assertFalse(Totp::verify($secret, '000000', 0, $ts));
        $this->assertStringContainsString('otpauth://totp/', Totp::provisioningUri('Point Of Sale', 'dono@exemplo.test', $secret));
    }

    public function test_escpos_drawer_kick_and_extension_drivers(): void
    {
        $escpos = new EscPosDriver;
        $kick = base64_decode($escpos->drawerKickCommand(), true);
        $this->assertSame("\x1B\x70\x00\x19\xFA", $kick);

        $fakePrinter = new FakePrinterDriver;
        $fakePrinter->drawerKickCommand();
        $this->assertSame(1, $fakePrinter->drawerKicks);

        $fiscal = new NullFiscalEmitter;
        $this->assertFalse($fiscal->emit(new Sale)['supported']);

        $erp = new NullErpConnector;
        $this->assertFalse($erp->pushSale(new Sale)['synced']);
        $this->assertFalse($erp->syncStock(new Product)['synced']);
    }
}
