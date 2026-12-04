<?php

namespace App\Drivers\Contracts;

use App\Models\Sale;

interface FiscalEmitter
{
    public function name(): string;

    /**
     * Ponto de extensão para NFC-e / SAT. Nesta versão retorna explicitamente que emissão fiscal está desativada.
     *
     * @return array{supported:bool, message:string, protocol:?string}
     */
    public function emit(Sale $sale): array;
}
