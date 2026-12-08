<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <title>Cupom {{ $sale->formattedCode() }}</title>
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
    <div class="c bold">{{ mb_strtoupper($sale->store->name) }}</div>
    @if($sale->store->document)<div class="c">{{ $sale->store->document }}</div>@endif
    <div class="c">{{ $sale->store->city }}</div>
    <div class="hr"></div>
    <div class="row"><span class="bold">RECIBO {{ $sale->formattedCode() }}</span><span>{{ $sale->reprint_count > 0 ? '2ª VIA #'.$sale->reprint_count : '1ª VIA' }}</span></div>
    <div>DATA: {{ \Illuminate\Support\Carbon::parse($sale->sold_at)->timezone(config('pos.timezone'))->format('d/m/Y H:i') }}</div>
    <div>OPERADOR: {{ $sale->operator->name ?? '-' }}</div>
    @if($sale->customer_name)<div>CLIENTE: {{ $sale->customer_name }}</div>@endif
    <div class="hr"></div>
    @foreach($sale->items as $item)
        <div class="bold">{{ $item->product_name }} @if($item->product_variant)({{ $item->product_variant }})@endif</div>
        <div class="row"><span>{{ $item->qty }}x {{ \App\Domain\Support\Money::format($item->unit_price_cents) }}</span><span>{{ \App\Domain\Support\Money::format($item->total_cents) }}</span></div>
    @endforeach
    <div class="hr"></div>
    <div class="row"><span>SUBTOTAL</span><span>{{ \App\Domain\Support\Money::format($sale->subtotal_cents) }}</span></div>
    @if($sale->discount_cents > 0)
        <div class="row"><span>DESCONTO</span><span>-{{ \App\Domain\Support\Money::format($sale->discount_cents) }}</span></div>
    @endif
    <div class="row bold"><span>TOTAL</span><span>{{ \App\Domain\Support\Money::format($sale->total_cents) }}</span></div>
    <div class="hr"></div>
    @foreach($sale->payments->whereNull('sale_installment_id') as $p)
        <div class="row"><span>{{ mb_strtoupper($p->displayLabel()) }}</span><span>{{ \App\Domain\Support\Money::format($p->amount_cents) }}</span></div>
    @endforeach
    @if($sale->change_cents > 0)
        <div class="row bold"><span>TROCO</span><span>{{ \App\Domain\Support\Money::format($sale->change_cents) }}</span></div>
    @endif
    @php($receivables = $sale->installments->where('kind', \App\Models\SaleInstallment::KIND_RECEIVABLE))
    @if($receivables->isNotEmpty())
        <div class="hr"></div>
        <div class="row"><span>TOTAL PAGO</span><span>{{ \App\Domain\Support\Money::format($sale->netPaidCents()) }}</span></div>
        <div class="row bold"><span>RESTO A PAGAR</span><span>{{ \App\Domain\Support\Money::format($sale->balance_cents) }}</span></div>
        @if($sale->isWrittenOff())
        <div class="row bold"><span>BAIXADO COMO PERDA</span><span>{{ \App\Domain\Support\Money::format($sale->written_off_cents) }}</span></div>
    @endif
        <div class="hr"></div>
        <div class="bold">PARCELAS A RECEBER</div>
        @foreach($receivables as $inst)
            <div class="row">
                <span>{{ $inst->label() }} {{ \Illuminate\Support\Carbon::parse($inst->due_date)->format('d/m/Y') }} ({{ mb_strtoupper($inst->statusLabel()) }})</span>
                <span>{{ \App\Domain\Support\Money::format($inst->amount_cents) }}</span>
            </div>
        @endforeach
    @endif
    <div class="hr"></div>
    <div class="c bold">SITUAÇÃO: {{ mb_strtoupper($sale->statusLabel()) }}</div>
    <div class="c bold">COMPROVANTE INTERNO DE VENDA</div>
    <div class="c">NÃO É DOCUMENTO FISCAL</div>
    @if($sale->store->receipt_footer)<div class="c" style="margin-top:4px">{{ $sale->store->receipt_footer }}</div>@endif

    <div class="no-print">
        <button onclick="window.print()" style="padding:8px 16px;font-weight:700;cursor:pointer">Imprimir agora</button>
    </div>
</body>
</html>
