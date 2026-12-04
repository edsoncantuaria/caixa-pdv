<?php

namespace App\Drivers\Fiscal;

use App\Drivers\Contracts\FiscalEmitter;
use App\Models\Sale;

class NullFiscalEmitter implements FiscalEmitter
{
    public function name(): string
    {
        return 'none';
    }

    public function emit(Sale $sale): array
    {
        return [
            'supported' => false,
            'message' => 'Emissão fiscal (NFC-e/SAT) não está habilitada nesta versão. O recibo emitido é apenas controle interno.',
            'protocol' => null,
        ];
    }
}
