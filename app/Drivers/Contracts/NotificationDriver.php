<?php

namespace App\Drivers\Contracts;

use App\Models\Sale;

interface NotificationDriver
{
    public function name(): string;

    public function buildSaleShareUrl(Sale $sale, string $publicUrl, ?string $phone = null): string;
}
