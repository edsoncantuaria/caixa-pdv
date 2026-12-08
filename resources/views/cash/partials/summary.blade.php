{{-- Acordeão: resumo do turno (relatório X) em linhas --}}
@php
    use App\Domain\Support\Money;
@endphp
<div class="px-[22px] pb-4 pt-2">
    <div class="flex items-center justify-between gap-2.5 border-b border-border py-3 text-sm">
        <span>Fundo de caixa</span>
        <strong class="tabular-nums">{{ Money::format($summary['opening_float_cents']) }}</strong>
    </div>
    <div class="flex items-center justify-between gap-2.5 border-b border-border py-3 text-sm">
        <span>Vendido no turno <span class="text-[12.5px] text-muted-foreground">· {{ $summary['sales_count'] }} venda(s){{ $summary['partial_sales_count'] > 0 ? ', '.$summary['partial_sales_count'].' parcial(is)' : '' }}, {{ $summary['cancelled_count'] }} cancelada(s)</span></span>
        <strong class="tabular-nums">{{ Money::format($summary['gross_sales_cents']) }}</strong>
    </div>
    <div class="flex items-center justify-between gap-2.5 border-b border-border py-3 text-sm">
        <span>Recebido no turno <span class="text-[12.5px] text-muted-foreground">· efetivamente pago no caixa{{ $summary['installment_receipts_cents'] > 0 ? ' (inclui '.Money::format($summary['installment_receipts_cents']).' de parcelas)' : '' }}</span></span>
        <strong class="tabular-nums">{{ Money::format($summary['received_total_cents']) }}</strong>
    </div>
    @if($summary['partial_balance_cents'] > 0)
        <div class="flex items-center justify-between gap-2.5 border-b border-border py-3 text-sm">
            <span>Resto a receber das vendas parciais <span class="text-[12.5px] text-muted-foreground">· não entra na gaveta deste turno</span></span>
            <strong class="tabular-nums text-warning-text">{{ Money::format($summary['partial_balance_cents']) }}</strong>
        </div>
    @endif
    <div class="flex items-center justify-between gap-2.5 border-b border-border py-3 text-sm">
        <span>Sangrias e suprimentos <span class="text-[12.5px] text-muted-foreground">· retiradas e entradas de troco</span></span>
        <strong class="tabular-nums"><span class="{{ $summary['withdrawals_cents'] > 0 ? 'text-destructive' : '' }}">{{ $summary['withdrawals_cents'] > 0 ? '−' : '' }}{{ Money::format($summary['withdrawals_cents'], false) }}</span> <span class="{{ $summary['supplies_cents'] > 0 ? 'text-success' : 'text-muted-foreground' }}">+{{ Money::format($summary['supplies_cents'], false) }}</span></strong>
    </div>
    <div class="flex items-center justify-between gap-2.5 py-3 text-sm">
        <span class="font-bold">Esperado na gaveta (dinheiro)</span>
        <strong class="tabular-nums">{{ $hideExpected ? 'Oculto' : Money::format($summary['expected_cash_cents']) }}</strong>
    </div>

    @if($summary['partial_sales']->isNotEmpty())
        <div class="mt-2 rounded-[12px] border border-border bg-background p-3.5" data-testid="cash-partial-sales">
            <div class="text-xs font-extrabold uppercase tracking-[0.08em] text-muted-foreground">Vendas parciais do turno</div>
            <ul class="mt-2 divide-y divide-border text-xs">
                @foreach($summary['partial_sales'] as $ps)
                    <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                        <span>
                            <a href="{{ route('receipts.show', $ps) }}" class="font-mono font-bold text-primary-text hover:underline">{{ $ps->formattedCode() }}</a>
                            · {{ $ps->customer_name ?: 'Cliente' }}
                            <span class="ml-1 rounded-[999px] bg-warning/15 px-2 py-0.5 text-[10px] font-bold text-warning-text">Parcial</span>
                        </span>
                        <span class="font-mono tabular-nums">
                            Recebido <strong>{{ Money::format($ps->netPaidCents()) }}</strong> · Resto <strong class="text-warning-text">{{ Money::format($ps->balance_cents) }}</strong>
                        </span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    @if($hideExpected)
        <p class="pb-1 text-[12.5px] text-muted-foreground">Fechamento cego ativo: o esperado não aparece para este perfil.</p>
    @endif
</div>
