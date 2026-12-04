<?php

namespace App\Rules;

use App\Domain\Document\Cnpj;
use App\Domain\Document\Cpf;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class CpfOrCnpj implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $length = strlen(Cnpj::digits((string) $value));

        $valid = match ($length) {
            11 => Cpf::isValid((string) $value),
            14 => Cnpj::isValid((string) $value),
            default => null,
        };

        if ($valid === null) {
            $fail('Informe um CPF (11 dígitos) ou um CNPJ (14 dígitos).');
        } elseif (! $valid) {
            $fail($length === 11 ? 'O CPF informado é inválido.' : 'O CNPJ informado é inválido.');
        }
    }
}
