<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <title>Comprovante {{ $sale->formattedCode() }} · Parcela {{ $installment->label() }}</title>
    <style>
        @page { margin: 2mm; size: {{ $widthMm }}mm auto; }
        body { font-family: ui-monospace, 'Courier New', monospace; font-size: {{ $widthMm <= 58 ? '11px' : '12px' }}; width: {{ $widthMm }}mm; margin: 0 auto; padding: 8px; color: #111; background: #fff; }
        .c { text-align: center; }
        .hr { border-top: 1px dashed #111; margin: 6px 0; }
        .row { display: flex; justify-content: space-between; gap: 6px; }
        .bold { font-weight: 700; }
        .no-print { margin-top: 14px; text-align: center; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="c bold">{{ mb_strtoupper($installment->store->name) }}</div>
    @if($installment->store->document)<div class="c">{{ $installment->store->document }}</div>@endif
    <div class="c">{{ $installment->store->city }}</div>
    <div class="hr"></div>
    <div class="c bold">COMPROVANTE DE PARCELA</div>
    <div class="row"><span>VENDA</span><span class="bold">{{ $sale->formattedCode() }}</span></div>
    <div class="row"><span>PARCELA</span><span class="bold">{{ $installment->label() }}</span></div>
    @if($sale->customer_name)<div>CLIENTE: {{ $sale->customer_name }}</div>@endif
    <div>VENCIMENTO: {{ \Illuminate\Support\Carbon::parse($installment->due_date)->format('d/m/Y') }}</div>
    <div>BAIXA: {{ \Illuminate\Support\Carbon::parse($installment->paid_at)->timezone(config('pos.timezone'))->format('d/m/Y H:i') }}</div>
    <div>OPERADOR: {{ $installment->paidBy?->name ?? '-' }}</div>
    <div class="hr"></div>
    <div class="row"><span>FORMA</span><span>{{ mb_strtoupper($installment->salePayment?->displayLabel() ?? ($installment->paidMethodLabel() ?? '-')) }}</span></div>
    <div class="row bold"><span>VALOR PAGO</span><span>{{ \App\Domain\Support\Money::format($installment->amount_cents) }}</span></div>
    <div class="hr"></div>
    <div class="row"><span>TOTAL VENDA</span><span>{{ \App\Domain\Support\Money::format($sale->total_cents) }}</span></div>
    <div class="row"><span>TOTAL PAGO</span><span>{{ \App\Domain\Support\Money::format($sale->netPaidCents()) }}</span></div>
    <div class="row bold"><span>RESTO A PAGAR</span><span>{{ \App\Domain\Support\Money::format($sale->balance_cents) }}</span></div>
    <div class="hr"></div>
    <div class="c bold">{{ $sale->isCompleted() ? 'VENDA QUITADA' : ($sale->isWrittenOff() ? 'VENDA ENCERRADA POR PERDA' : 'SALDO RESTANTE EM ABERTO') }}</div>
    <div class="c">NÃO É DOCUMENTO FISCAL</div>
    <div class="no-print">
        <button onclick="window.print()" style="padding:8px 16px;font-weight:700;cursor:pointer">Imprimir agora</button>
    </div>
</body>
</html>
