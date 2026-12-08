<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1C1917; margin: 0; padding: 24px; }
        .head { border-bottom: 2px solid #8A5A00; padding-bottom: 12px; margin-bottom: 16px; }
        h1 { margin: 0; font-size: 20px; color: #8A5A00; }
        .meta { color: #57534E; font-size: 11px; margin-top: 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 14px; }
        td { padding: 8px 6px; border-bottom: 1px solid #E7E5E4; }
        .r { text-align: right; }
        .grand { font-size: 16px; font-weight: bold; color: #8A5A00; border-top: 2px solid #1C1917; }
        .notice { margin-top: 28px; padding: 10px; background: #FDFBF6; border: 1px solid #E7E5E4; text-align: center; font-size: 11px; color: #57534E; }
    </style>
</head>
<body>
    <div class="head">
        <h1>{{ $installment->store->name }}</h1>
        <div class="meta">
            Comprovante de recebimento de parcela · Venda {{ $sale->formattedCode() }} · Parcela {{ $installment->label() }}
            @if($installment->store->document) · {{ $installment->store->document }} @endif
        </div>
        @if($sale->customer_name)<div class="meta">Cliente: {{ $sale->customer_name }}</div>@endif
    </div>

    <table>
        <tr><td>Vencimento da parcela</td><td class="r">{{ \Illuminate\Support\Carbon::parse($installment->due_date)->format('d/m/Y') }}</td></tr>
        <tr><td>Data do recebimento</td><td class="r">{{ \Illuminate\Support\Carbon::parse($installment->paid_at)->timezone(config('pos.timezone'))->format('d/m/Y H:i') }}</td></tr>
        <tr><td>Forma de pagamento</td><td class="r">{{ $installment->salePayment?->displayLabel() ?? ($installment->paidMethodLabel() ?? '-') }}</td></tr>
        <tr><td>Operador</td><td class="r">{{ $installment->paidBy?->name ?? '-' }}</td></tr>
        <tr><td class="grand">Valor recebido</td><td class="r grand">{{ \App\Domain\Support\Money::format($installment->amount_cents) }}</td></tr>
    </table>

    <table>
        <tr><td>Total da venda</td><td class="r">{{ \App\Domain\Support\Money::format($sale->total_cents) }}</td></tr>
        <tr><td>Total já pago</td><td class="r">{{ \App\Domain\Support\Money::format($sale->netPaidCents()) }}</td></tr>
        <tr><td><strong>Resto a pagar</strong></td><td class="r"><strong>{{ \App\Domain\Support\Money::format($sale->balance_cents) }}</strong></td></tr>
        <tr><td>Situação da venda</td><td class="r"><strong>{{ $sale->statusLabel() }}</strong></td></tr>
    </table>

    <div class="notice">
        Comprovante interno de recebimento de parcela — não é documento fiscal.
    </div>
</body>
</html>
