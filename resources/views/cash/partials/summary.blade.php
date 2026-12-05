@php use App\Domain\Support\Money; @endphp

{{-- Resumo do turno (relatório X) --}}
<div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
    <div class="rounded-[12px] border border-border bg-card p-4 shadow-soft">
        <div class="text-xs font-medium text-muted-foreground">Fundo de caixa</div>
        <div class="mt-1.5 text-2xl font-bold tabular-nums">{{ Money::format($summary['opening_float_cents']) }}</div>
        <div class="mt-0.5 text-xs text-muted-foreground">Abertura do turno</div>
    </div>
    <div class="rounded-[12px] border border-border bg-card p-4 shadow-soft">
        <div class="text-xs font-medium text-muted-foreground">Vendas do turno</div>
        <div class="mt-1.5 text-2xl font-bold tabular-nums">{{ Money::format($summary['gross_sales_cents']) }}</div>
        <div class="mt-0.5 text-xs text-muted-foreground">{{ $summary['sales_count'] }} venda(s) · {{ $summary['cancelled_count'] }} cancelada(s)</div>
    </div>
    <div class="rounded-[12px] border border-border bg-card p-4 shadow-soft">
        <div class="text-xs font-medium text-muted-foreground">Sangrias e suprimentos</div>
        <div class="mt-1.5 text-2xl font-bold tabular-nums"><span class="{{ $summary["withdrawals_cents"] > 0 ? "text-destructive" : "" }}">{{ $summary["withdrawals_cents"] > 0 ? "−" : "" }}{{ Money::format($summary["withdrawals_cents"], false) }}</span> <span class="text-base font-semibold {{ $summary["supplies_cents"] > 0 ? "text-success" : "text-muted-foreground" }}">+{{ Money::format($summary["supplies_cents"], false) }}</span></div>
        <div class="mt-0.5 text-xs text-muted-foreground">Retiradas e entradas de troco</div>
    </div>
    <div class="rounded-[12px] border border-border border-l-4 border-l-primary bg-card p-4 shadow-soft">
        <div class="text-xs font-medium text-muted-foreground">Esperado na gaveta (dinheiro)</div>
        <div class="mt-1.5 text-2xl font-bold tabular-nums">{{ $hideExpected ? 'Oculto' : Money::format($summary['expected_cash_cents']) }}</div>
        <div class="mt-0.5 text-xs text-muted-foreground">{{ $hideExpected ? 'Fechamento cego ativo' : 'Fundo + dinheiro vendido ± movimentações' }}</div>
    </div>
</div>
