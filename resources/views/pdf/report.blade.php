<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #102325; padding: 20px; }
        h1 { margin: 0; font-size: 18px; color: #0B5D60; }
        .sub { color: #476164; margin-bottom: 14px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border-bottom: 1px solid #D4E2E3; padding: 6px; text-align: left; }
        .r { text-align: right; }
        .kpi { display: inline-block; width: 31%; padding: 8px; background: #F4F8F8; border: 1px solid #D4E2E3; margin-right: 1%; }
        .note { margin-top: 22px; font-size: 10px; color: #476164; }
    </style>
</head>
<body>
    <h1>Relatório de vendas — {{ $store->name }}</h1>
    <div class="sub">Período: {{ $from->format('d/m/Y') }} a {{ $to->format('d/m/Y') }}</div>

    <div>
        <div class="kpi"><strong>Vendido no período</strong><br>{{ \App\Domain\Support\Money::format($report['revenue_cents']) }} ({{ $report['sales_count'] }} vendas)</div>
        <div class="kpi"><strong>Recebido no período</strong><br>{{ \App\Domain\Support\Money::format($report['received_cents']) }}</div>
        <div class="kpi"><strong>A receber (aberto)</strong><br>{{ \App\Domain\Support\Money::format($report['receivable_open_cents']) }}</div>
        @if($report['written_off_cents'] > 0)
            <div class="kpi"><strong>Perdas no período</strong><br>{{ \App\Domain\Support\Money::format($report['written_off_cents']) }}</div>
        @endif
    </div>

    <h3>Por forma de pagamento</h3>
    <table>
        <thead><tr><th>Forma</th><th class="r">Total</th></tr></thead>
        <tbody>
            @foreach($paymentMethods as $key => $label)
                <tr><td>{{ $label }}</td><td class="r">{{ \App\Domain\Support\Money::format((int) ($report['by_method'][$key] ?? 0)) }}</td></tr>
            @endforeach
        </tbody>
    </table>

    <h3>Mais vendidos</h3>
    <table>
        <thead><tr><th>Produto</th><th class="r">Qtd</th><th class="r">Total</th></tr></thead>
        <tbody>
            @foreach($report['top_products'] as $item)
                <tr><td>{{ $item->product_name }}</td><td class="r">{{ $item->total_qty }}</td><td class="r">{{ \App\Domain\Support\Money::format((int) $item->total_cents) }}</td></tr>
            @endforeach
        </tbody>
    </table>

    <div class="note">Relatório gerencial interno gerado pelo Point Of Sale (P.O.S.). Para obrigações fiscais e DASN-SIMEI, confira com seu contador.</div>
</body>
</html>
