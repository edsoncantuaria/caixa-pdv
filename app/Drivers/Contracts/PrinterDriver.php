<?php

namespace App\Drivers\Contracts;

use App\Models\Sale;

interface PrinterDriver
{
    public function name(): string;

    /**
     * Gera payload pronto para impressão térmica (bytes ESC/POS em hex/base64 ou texto).
     *
     * @return array{driver:string, width_mm:int, escpos_base64:string, preview_text:string}
     */
    public function formatReceipt(Sale $sale, int $widthMm = 80): array;

    /**
     * Comando de abertura da gaveta de dinheiro (ESC p).
     */
    public function drawerKickCommand(): string;
}
