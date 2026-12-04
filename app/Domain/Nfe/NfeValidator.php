<?php

namespace App\Domain\Nfe;

use App\Domain\Document\Cnpj;

class NfeValidator
{
    public function validate(Nfe $nfe, ?string $storeDocument = null): NfeValidationReport
    {
        $report = new NfeValidationReport;

        $this->validateAccessKey($nfe->accessKey, $report);
        $this->validateTotals($nfe, $report);
        $this->validateFractionalItems($nfe, $report);
        $this->validateRecipient($nfe, $storeDocument, $report);

        return $report;
    }

    public function validateAccessKey(string $key, NfeValidationReport $report): void
    {
        $digits = preg_replace('/\D/', '', $key) ?? '';

        if (strlen($digits) !== 44) {
            $report->addError('A chave de acesso deve ter 44 dígitos (encontrados '.strlen($digits).').');

            return;
        }

        $expected = $this->accessKeyCheckDigit(substr($digits, 0, 43));
        $actual = (int) $digits[43];

        if ($expected !== $actual) {
            $report->addError("A chave de acesso tem dígito verificador inválido (esperado {$expected}, encontrado {$actual}).");
        }
    }

    public function accessKeyCheckDigit(string $base43): int
    {
        $sum = 0;
        $weight = 2;

        for ($i = strlen($base43) - 1; $i >= 0; $i--) {
            $sum += ((int) $base43[$i]) * $weight;
            $weight++;
            if ($weight > 9) {
                $weight = 2;
            }
        }

        $remainder = $sum % 11;

        if ($remainder === 0 || $remainder === 1) {
            return 0;
        }

        return 11 - $remainder;
    }

    private function validateTotals(Nfe $nfe, NfeValidationReport $report): void
    {
        $sum = 0;
        foreach ($nfe->items as $item) {
            $sum += $item->totalCents;
        }

        if ($sum !== $nfe->totals->productsCents) {
            $sumFmt = $this->formatCents($sum);
            $totalFmt = $this->formatCents($nfe->totals->productsCents);
            $report->addWarning("A soma dos itens ({$sumFmt}) difere do total de produtos da nota ({$totalFmt}). Confira os valores antes de dar entrada.");
        }
    }

    private function validateFractionalItems(Nfe $nfe, NfeValidationReport $report): void
    {
        $fractional = [];
        foreach ($nfe->items as $item) {
            if ($item->quantityIsFractional()) {
                $qty = rtrim(rtrim(number_format($item->quantity, 4, ',', '.'), '0'), ',');
                $fractional[] = "{$item->name} ({$qty} {$item->unit})";
            }
        }

        if ($fractional !== []) {
            $report->addWarning('A nota tem item(ns) com quantidade fracionada: '.implode('; ', $fractional).'. O estoque do Point Of Sale é controlado por unidade inteira; a quantidade será arredondada na entrada.');
        }
    }

    private function validateRecipient(Nfe $nfe, ?string $storeDocument, NfeValidationReport $report): void
    {
        $storeDoc = Cnpj::digits($storeDocument);
        $recipientDoc = $nfe->recipient?->document();
        $recipientDigits = Cnpj::digits($recipientDoc);

        if ($storeDoc === '' || $recipientDigits === '') {
            return;
        }

        if ($storeDoc !== $recipientDigits) {
            $recipientFormatted = $nfe->recipient?->documentFormatted() ?? $recipientDigits;
            $report->addWarning("O destinatário da nota ({$recipientFormatted}) é diferente do documento da sua loja. Confira se esta nota é para esta loja.");
        }
    }

    private function formatCents(int $cents): string
    {
        return 'R$ '.number_format($cents / 100, 2, ',', '.');
    }
}
