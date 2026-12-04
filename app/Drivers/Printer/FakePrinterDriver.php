<?php

namespace App\Drivers\Printer;

use App\Drivers\Contracts\PrinterDriver;
use App\Models\Sale;

class FakePrinterDriver implements PrinterDriver
{
    /** @var array<int, array<string, mixed>> */
    public array $printed = [];

    public int $drawerKicks = 0;

    public function name(): string
    {
        return 'fake';
    }

    public function formatReceipt(Sale $sale, int $widthMm = 80): array
    {
        $payload = (new EscPosDriver)->formatReceipt($sale, $widthMm);
        $payload['driver'] = 'fake';
        $this->printed[] = ['sale_id' => $sale->id, 'width_mm' => $widthMm];

        return $payload;
    }

    public function drawerKickCommand(): string
    {
        $this->drawerKicks++;

        return base64_encode("\x1B\x70\x00\x19\xFA");
    }
}
