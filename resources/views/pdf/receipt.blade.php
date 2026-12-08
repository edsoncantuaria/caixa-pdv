<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #102325; margin: 0; padding: 24px; }
        .head { border-bottom: 2px solid #0E7478; padding-bottom: 12px; margin-bottom: 16px; }
        h1 { margin: 0; font-size: 20px; color: #0B5D60; }
        .meta { color: #476164; font-size: 11px; margin-top: 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 14px; }
        th, td { padding: 8px 6px; border-bottom: 1px solid #D4E2E3; text-align: left; }
        th { font-size: 11px; color: #476164; }
        .r { text-align: right; }
        .tot { margin-top: 16px; width: 260px; margin-left: auto; }
        .tot td { border: none; padding: 4px 0; }
        .grand { font-size: 16px; font-weight: bold; color: #0B5D60; border-top: 1px solid #D4E2E3 !important; padding-top: 8px !important; }
        .notice { margin-top: 28px; padding: 10px; background: #F4F8F8; border: 1px solid #D4E2E3; text-align: center; font-size: 11px; color: #476164; }
    </style>
</head>
<body>
    <div class="head">
        <h1>{{ $sale->store->name }}</h1>
        <div class="meta">
            Recibo {{ $sale->formattedCode() }} · {{ \Illuminate\Support\Carbon::parse($sale->sold_at)->timezone(config('pos.timezone'))->format('d/m/Y H:i') }}
            @if($sale->store->document) · {{ $sale->store->document }} @endif
            · {{ $sale->store->city }}
        </div>
        @if($sale->customer_name)<div class="meta">Cliente: {{ $sale->customer_name }}</div>@endif
    </div>

    <table>
        <thead>
            <tr>
                <th>Produto</th>
                <th class="r">Qtd</th>
                <th class="r">Unitário</th>
                <th class="r">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach($sale->items as $item)
                <tr>
                    <td>{{ $item->product_name }} @if($item->product_variant)({{ $item->product_variant }})@endif</td>
                    <td class="r">{{ $item->qty }}</td>
                    <td class="r">{{ \App\Domain\Support\Money::format($item->unit_price_cents) }}</td>
                    <td class="r">{{ \App\Domain\Support\Money::format($item->total_cents) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="tot">
        <tr><td>Subtotal</td><td class="r">{{ \App\Domain\Support\Money::format($sale->subtotal_cents) }}</td></tr>
        @if($sale->discount_cents > 0)
            <tr><td>Desconto</td><td class="r">-{{ \App\Domain\Support\Money::format($sale->discount_cents) }}</td></tr>
        @endif
        <tr><td class="grand">Total</td><td class="r grand">{{ \App\Domain\Support\Money::format($sale->total_cents) }}</td></tr>
        @foreach($sale->payments->whereNull('sale_installment_id') as $p)
            <tr><td>{{ $p->displayLabel() }}</td><td class="r">{{ \App\Domain\Support\Money::format($p->amount_cents) }}</td></tr>
        @endforeach
        @if($sale->change_cents > 0)
            <tr><td>Troco</td><td class="r">{{ \App\Domain\Support\Money::format($sale->change_cents) }}</td></tr>
        @endif
        @php($receivables = $sale->installments->where('kind', \App\Models\SaleInstallment::KIND_RECEIVABLE))
        @if($receivables->isNotEmpty())
            <tr><td><strong>Total pago</strong></td><td class="r"><strong>{{ \App\Domain\Support\Money::format($sale->netPaidCents()) }}</strong></td></tr>
            <tr><td><strong>Resto a pagar</strong></td><td class="r"><strong>{{ \App\Domain\Support\Money::format($sale->balance_cents) }}</strong></td></tr>
            @if($sale->isWrittenOff())
                <tr><td>Baixado como perda</td><td class="r">{{ \App\Domain\Support\Money::format($sale->written_off_cents) }}</td></tr>
            @endif
        @endif
        <tr><td>Situação</td><td class="r"><strong>{{ $sale->statusLabel() }}</strong></td></tr>
    </table>

    @if($receivables->isNotEmpty())
        <table>
            <thead>
                <tr>
                    <th>Parcela</th>
                    <th>Vencimento</th>
                    <th>Situação</th>
                    <th class="r">Valor</th>
                </tr>
            </thead>
            <tbody>
                @foreach($receivables as $inst)
                    <tr>
                        <td>{{ $inst->label() }}</td>
                        <td>{{ \Illuminate\Support\Carbon::parse($inst->due_date)->format('d/m/Y') }}</td>
                        <td>{{ $inst->statusLabel() }}@if($inst->isPaid() && $inst->paidMethodLabel()) · {{ $inst->paidMethodLabel() }}@endif</td>
                        <td class="r">{{ \App\Domain\Support\Money::format($inst->amount_cents) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="notice">
        Comprovante interno de venda — não é documento fiscal.
        @if($sale->store->receipt_footer)<br>{{ $sale->store->receipt_footer }}@endif
    </div>
</body>
</html>
