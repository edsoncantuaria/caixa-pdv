<?php

namespace App\Drivers\Notification;

use App\Domain\Support\Money;
use App\Drivers\Contracts\NotificationDriver;
use App\Models\Sale;

class WhatsAppLinkDriver implements NotificationDriver
{
    public function name(): string
    {
        return 'whatsapp_link';
    }

    public function buildSaleShareUrl(Sale $sale, string $publicUrl, ?string $phone = null): string
    {
        $sale->loadMissing('store');
        $text = sprintf(
            'Olá! Segue o recibo %s da %s no valor de %s: %s (comprovante interno, sem valor fiscal).',
            $sale->formattedCode(),
            $sale->store->name,
            Money::format($sale->total_cents),
            $publicUrl,
        );

        $digits = $phone ? preg_replace('/\D/', '', $phone) : '';

        return $digits !== ''
            ? "https://wa.me/{$digits}?text=".rawurlencode($text)
            : 'https://wa.me/?text='.rawurlencode($text);
    }
}
