<?php

namespace Tests\Unit;

use App\Domain\Document\Cnpj;
use App\Domain\Document\Cpf;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CnpjTest extends TestCase
{
    #[DataProvider('valid')]
    public function test_accepts_valid_cnpj(string $value): void
    {
        $this->assertTrue(Cnpj::isValid($value));
    }

    /** @return array<string, array{string}> */
    public static function valid(): array
    {
        return ['mascarado' => ['00.000.000/0001-91'], 'só dígitos' => ['11222333000181'], 'outro' => ['11.444.777/0001-61']];
    }

    #[DataProvider('invalid')]
    public function test_rejects_invalid_cnpj(string $value): void
    {
        $this->assertFalse(Cnpj::isValid($value));
    }

    /** @return array<string, array{string}> */
    public static function invalid(): array
    {
        return ['dígito errado' => ['11.222.333/0001-82'], 'repetido' => ['11111111111111'], 'curto' => ['1122233300018'], 'vazio' => ['']];
    }

    public function test_formats_digits(): void
    {
        $this->assertSame('11.222.333/0001-81', Cnpj::format('11222333000181'));
        $this->assertSame('123', Cnpj::format('123'));
    }

    public function test_cpf_check_digits(): void
    {
        $this->assertTrue(Cpf::isValid('529.982.247-25'));
        $this->assertFalse(Cpf::isValid('529.982.247-24'));
        $this->assertFalse(Cpf::isValid('11111111111'));
    }
}
