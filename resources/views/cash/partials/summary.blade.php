{{-- Acordeão: resumo do turno (relatório X) em linhas --}}
<div class="px-[22px] pb-4 pt-2">
    <div class="flex items-center justify-between gap-2.5 border-b border-border py-3 text-sm last:border-b-0">
        <span>Fundo de caixa</span>
        <strong class="tabular-nums">{{ \App\Domain\Support\Money::format($summary['opening_float_cents']) }}</strong>
    </div>
    <div class="flex items-center justify-between gap-2.5 border-b border-border py-3 text-sm last:border-b-0">
        <span>Vendas do turno <span class="text-[12.5px] text-muted-foreground">· {{ $summary['sales_count'] }} venda(s), {{ $summary['cancelled_count'] }} cancelada(s)</span></span>
        <strong class="tabular-nums">{{ \App\Domain\Support\Money::format($summary['gross_sales_cents']) }}</strong>
    </div>
    <div class="flex items-center justify-between gap-2.5 border-b border-border py-3 text-sm last:border-b-0">
        <span>Sangrias e suprimentos <span class="text-[12.5px] text-muted-foreground">· retiradas e entradas de troco</span></span>
        <strong class="tabular-nums"><span class="{{ $summary['withdrawals_cents'] > 0 ? 'text-destructive' : '' }}">{{ $summary['withdrawals_cents'] > 0 ? '−' : '' }}{{ \App\Domain\Support\Money::format($summary['withdrawals_cents'], false) }}</span> <span class="{{ $summary['supplies_cents'] > 0 ? 'text-success' : 'text-muted-foreground' }}">+{{ \App\Domain\Support\Money::format($summary['supplies_cents'], false) }}</span></strong>
    </div>
    <div class="flex items-center justify-between gap-2.5 py-3 text-sm">
        <span class="font-bold">Esperado na gaveta (dinheiro)</span>
        <strong class="tabular-nums">{{ $hideExpected ? 'Oculto' : \App\Domain\Support\Money::format($summary['expected_cash_cents']) }}</strong>
    </div>
    @if($hideExpected)
        <p class="pb-1 text-[12.5px] text-muted-foreground">Fechamento cego ativo: o esperado não aparece para este perfil.</p>
    @endif
</div>
