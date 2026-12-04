<?php

namespace App\Drivers\Printer;

use App\Domain\Support\Money;
use App\Drivers\Contracts\PrinterDriver;
use App\Models\Sale;
use Illuminate\Support\Carbon;

class EscPosDriver implements PrinterDriver
{
    public function name(): string
    {
        return 'escpos';
    }

    public function formatReceipt(Sale $sale, int $widthMm = 80): array
    {
        $sale->loadMissing(['store', 'items', 'payments', 'operator']);
        $cols = $widthMm <= 58 ? 32 : 48;
        $sep = str_repeat('-', $cols);

        $lines = [
            $this->center(mb_strtoupper($sale->store->name), $cols),
            $sale->store->document ? $this->center($sale->store->document, $cols) : null,
            $this->center($sale->store->city, $cols),
            $sep,
            "RECIBO {$sale->formattedCode()}".($sale->reprint_count > 0 ? " (REIMP #{$sale->reprint_count})" : ''),
            'DATA: '.Carbon::parse($sale->sold_at)->timezone((string) config('pos.timezone'))->format('d/m/Y H:i'),
            'OPERADOR: '.($sale->operator->name ?? '-'),
            $sale->customer_name ? 'CLIENTE: '.$sale->customer_name : null,
            $sep,
        ];

        foreach ($sale->items as $item) {
            $name = $item->product_variant ? "{$item->product_name} ({$item->product_variant})" : $item->product_name;
            $lines[] = mb_substr($name, 0, $cols);
            $left = "  {$item->qty}x ".Money::format($item->unit_price_cents);
            $right = Money::format($item->total_cents);
            $lines[] = $this->lr($left, $right, $cols);
        }

        $lines[] = $sep;
        $lines[] = $this->lr('SUBTOTAL', Money::format($sale->subtotal_cents), $cols);
        if ($sale->discount_cents > 0) {
            $lines[] = $this->lr('DESCONTO', '-'.Money::format($sale->discount_cents), $cols);
        }
        $lines[] = $this->lr('TOTAL', Money::format($sale->total_cents), $cols);
        $lines[] = $sep;

        foreach ($sale->payments as $p) {
            $lines[] = $this->lr($p->methodLabel(), Money::format($p->amount_cents), $cols);
        }
        if ($sale->change_cents > 0) {
            $lines[] = $this->lr('TROCO', Money::format($sale->change_cents), $cols);
        }

        $lines[] = $sep;
        $lines[] = $this->center('COMPROVANTE INTERNO DE VENDA', $cols);
        $lines[] = $this->center('NAO E DOCUMENTO FISCAL', $cols);
        if ($sale->store->receipt_footer) {
            $lines[] = $this->center($sale->store->receipt_footer, $cols);
        }

        $text = implode("\n", array_values(array_filter($lines, fn ($l) => $l !== null)))."\n\n\n";
        $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text) ?: $text;

        // ESC @ (init) + text + GS V B 0 (partial cut)
        $bytes = "\x1B\x40".$ascii."\x1D\x56\x42\x00";

        return [
            'driver' => $this->name(),
            'width_mm' => $widthMm,
            'escpos_base64' => base64_encode($bytes),
            'preview_text' => $text,
        ];
    }

    public function drawerKickCommand(): string
    {
        // ESC p m t1 t2 (Pin 2, 50ms on, 250ms off)
        return base64_encode("\x1B\x70\x00\x19\xFA");
    }

    private function center(string $text, int $cols): string
    {
        $len = mb_strlen($text);
        if ($len >= $cols) {
            return mb_substr($text, 0, $cols);
        }

        return str_repeat(' ', (int) floor(($cols - $len) / 2)).$text;
    }

    private function lr(string $left, string $right, int $cols): string
    {
        $space = max(1, $cols - mb_strlen($left) - mb_strlen($right));

        return $left.str_repeat(' ', $space).$right;
    }
}
