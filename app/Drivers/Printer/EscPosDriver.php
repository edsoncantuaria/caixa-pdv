<?php

namespace App\Drivers\Printer;

use App\Domain\Support\Money;
use App\Drivers\Contracts\PrinterDriver;
use App\Models\Sale;
use App\Models\SaleInstallment;
use Illuminate\Support\Carbon;

class EscPosDriver implements PrinterDriver
{
    public function name(): string
    {
        return 'escpos';
    }

    public function formatReceipt(Sale $sale, int $widthMm = 80): array
    {
        $sale->loadMissing(['store', 'items', 'payments', 'installments', 'operator']);
        $cols = $widthMm <= 58 ? 32 : 48;
        $sep = str_repeat('-', $cols);

        $lines = [
            ...$this->headerLines($sale, $cols, $sep),
            ...$this->itemLines($sale, $cols, $sep),
            ...$this->totalLines($sale, $cols, $sep),
            ...$this->paymentLines($sale, $cols, $sep),
            ...$this->footerLines($sale, $cols),
        ];

        $text = implode("\n", array_values(array_filter($lines, fn ($line) => $line !== null)))."\n\n\n";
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

    /**
     * @return array<int, string|null>
     */
    private function headerLines(Sale $sale, int $cols, string $sep): array
    {
        $receipt = "RECIBO {$sale->formattedCode()}".($sale->reprint_count > 0 ? " (REIMP #{$sale->reprint_count})" : '');

        return [
            $this->center(mb_strtoupper($sale->store->name), $cols),
            $sale->store->document ? $this->center($sale->store->document, $cols) : null,
            $this->center($sale->store->city, $cols),
            $sep,
            $receipt,
            'DATA: '.Carbon::parse($sale->sold_at)->timezone((string) config('pos.timezone'))->format('d/m/Y H:i'),
            'OPERADOR: '.($sale->operator->name ?? '-'),
            $sale->customer_name ? 'CLIENTE: '.$sale->customer_name : null,
            $sep,
        ];
    }

    /**
     * @return array<int, string>
     */
    private function itemLines(Sale $sale, int $cols, string $sep): array
    {
        $lines = [];
        foreach ($sale->items as $item) {
            $name = $item->product_variant ? "{$item->product_name} ({$item->product_variant})" : $item->product_name;
            $lines[] = mb_substr($name, 0, $cols);
            $left = "  {$item->qty}x ".Money::format($item->unit_price_cents);
            $lines[] = $this->lr($left, Money::format($item->total_cents), $cols);
        }

        $lines[] = $sep;

        return $lines;
    }

    /**
     * @return array<int, string>
     */
    private function totalLines(Sale $sale, int $cols, string $sep): array
    {
        $lines = [
            $this->lr('SUBTOTAL', Money::format($sale->subtotal_cents), $cols),
        ];

        if ($sale->discount_cents > 0) {
            $lines[] = $this->lr('DESCONTO', '-'.Money::format($sale->discount_cents), $cols);
        }

        $lines[] = $this->lr('TOTAL', Money::format($sale->total_cents), $cols);
        $lines[] = $sep;

        return $lines;
    }

    /**
     * @return array<int, string>
     */
    private function paymentLines(Sale $sale, int $cols, string $sep): array
    {
        $lines = [];
        // Baixas posteriores aparecem na lista de parcelas, não como pagamento da venda.
        foreach ($sale->payments->whereNull('sale_installment_id') as $payment) {
            if ($payment->installments > 1) {
                // O rótulo parcelado é longo: ocupa linhas próprias para caber em 58 mm.
                $lines[] = wordwrap($payment->displayLabel(), $cols);
                $lines[] = $this->lr('', Money::format($payment->amount_cents), $cols);

                continue;
            }
            $lines[] = $this->lr($payment->methodLabel(), Money::format($payment->amount_cents), $cols);
        }

        if ($sale->change_cents > 0) {
            $lines[] = $this->lr('TROCO', Money::format($sale->change_cents), $cols);
        }

        $lines[] = $sep;

        return [...$lines, ...$this->receivableLines($sale, $cols, $sep)];
    }

    /**
     * @return array<int, string>
     */
    private function receivableLines(Sale $sale, int $cols, string $sep): array
    {
        $receivables = $sale->installments->where('kind', SaleInstallment::KIND_RECEIVABLE);
        if ($receivables->isEmpty()) {
            return [];
        }

        $lines = [
            $this->lr('TOTAL PAGO', Money::format($sale->netPaidCents()), $cols),
            $this->lr('RESTO A PAGAR', Money::format($sale->balance_cents), $cols),
            'PARCELAS A RECEBER',
        ];
        if ($sale->isWrittenOff()) {
            array_splice($lines, 2, 0, [$this->lr('PERDA', Money::format($sale->written_off_cents), $cols)]);
        }
        foreach ($receivables as $installment) {
            $due = Carbon::parse($installment->due_date)->format('d/m/Y');
            $lines[] = $this->lr("{$installment->label()} {$due}", Money::format($installment->amount_cents), $cols);
            $lines[] = '  '.mb_strtoupper($installment->statusLabel());
        }
        $lines[] = 'SITUACAO: '.mb_strtoupper($sale->statusLabel());
        $lines[] = $sep;

        return $lines;
    }

    /**
     * @return array<int, string>
     */
    private function footerLines(Sale $sale, int $cols): array
    {
        $lines = [
            $this->center('COMPROVANTE INTERNO DE VENDA', $cols),
            $this->center('NAO E DOCUMENTO FISCAL', $cols),
        ];

        if ($sale->store->receipt_footer) {
            $lines[] = $this->center($sale->store->receipt_footer, $cols);
        }

        return $lines;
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
