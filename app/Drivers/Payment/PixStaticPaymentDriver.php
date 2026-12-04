<?php

namespace App\Drivers\Payment;

use App\Domain\Support\PixBrCode;
use App\Drivers\Contracts\PaymentDriver;
use App\Models\Store;

class PixStaticPaymentDriver implements PaymentDriver
{
    public function name(): string
    {
        return 'pix_static';
    }

    public function createIntent(Store $store, int $amountCents, string $reference): array
    {
        if (! $store->pix_key) {
            return [
                'provider' => $this->name(),
                'status' => 'unconfigured',
                'reference' => $reference,
            ];
        }

        $brcode = PixBrCode::generate(
            $store->pix_key,
            $store->pix_merchant_name ?: $store->name,
            $store->city ?: 'BRASIL',
            $amountCents,
            $reference,
        );

        return [
            'provider' => $this->name(),
            'status' => 'awaiting_manual_confirmation',
            'reference' => $reference,
            'payload' => $brcode,
            'qr_svg' => PixBrCode::toSvg($brcode),
        ];
    }
}
