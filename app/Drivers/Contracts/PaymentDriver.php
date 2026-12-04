<?php

namespace App\Drivers\Contracts;

use App\Models\Store;

interface PaymentDriver
{
    public function name(): string;

    /**
     * @return array{provider:string, status:string, reference:string, payload?:string, qr_svg?:string}
     */
    public function createIntent(Store $store, int $amountCents, string $reference): array;
}
