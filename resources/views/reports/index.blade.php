@extends('layouts.app')

@section('title', 'Relatórios · Point Of Sale')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight">Relatórios</h1>
            <p class="text-xs text-muted-foreground">Resumo de vendas, formas de pagamento, mais vendidos, diferenças de caixa e estoque baixo.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('reports.csv', ['de' => $from, 'ate' => $to]) }}" class="inline-flex h-10 items-center rounded-[6px] border border-input bg-card px-4 text-xs font-bold hover:bg-muted">Exportar CSV</a>
            <a href="{{ route('reports.pdf', ['de' => $from, 'ate' => $to]) }}" target="_blank" class="inline-flex h-10 items-center rounded-[6px] bg-primary px-4 text-xs font-bold text-primary-foreground">Exportar PDF</a>
        </div>
    </div>

    <form method="GET" class="flex flex-wrap items-end gap-3 rounded-[24px] border border-border bg-card p-4 shadow-sm">
        <div>
            <label for="de" class="block text-xs font-bold">De</label>
            <input id="de" name="de" type="date" value="{{ $from }}" class="mt-1 h-10 rounded-[6px] border border-input bg-background px-3 text-xs font-semibold">
        </div>
        <div>
            <label for="ate" class="block text-xs font-bold">Até</label>
            <input id="ate" name="ate" type="date" value="{{ $to }}" class="mt-1 h-10 rounded-[6px] border border-input bg-background px-3 text-xs font-semibold">
        </div>
        <button type="submit" class="h-10 rounded-[6px] bg-primary px-5 text-xs font-bold text-primary-foreground">Atualizar período</button>
    </form>

    {{-- KPIs --}}
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-[24px] border border-border bg-card p-5 shadow-sm">
            <div class="text-xs font-bold text-muted-foreground">Faturamento no período</div>
            <div class="mt-2 text-2xl font-extrabold tracking-tight text-primary-text tabular-nums">{{ \App\Domain\Support\Money::format($report['revenue_cents']) }}</div>
        </div>
        <div class="rounded-[24px] border border-border bg-card p-5 shadow-sm">
            <div class="text-xs font-bold text-muted-foreground">Vendas concluídas</div>
            <div class="mt-2 text-2xl font-extrabold tracking-tight tabular-nums">{{ $report['sales_count'] }}</div>
            <div class="mt-1 text-xs text-muted-foreground">{{ $report['cancelled_count'] }} cancelada(s)</div>
        </div>
        <div class="rounded-[24px] border border-border bg-card p-5 shadow-sm">
            <div class="text-xs font-bold text-muted-foreground">Ticket médio</div>
            <div class="mt-2 text-2xl font-extrabold tracking-tight tabular-nums">{{ \App\Domain\Support\Money::format($report['avg_ticket_cents']) }}</div>
        </div>
        @if($store->mei_enabled)
        <div class="rounded-[24px] border border-border bg-card p-5 shadow-sm">
            <div class="text-xs font-bold text-muted-foreground">Limite anual MEI ({{ now()->year }})</div>
            <div class="mt-2 text-2xl font-extrabold tracking-tight tabular-nums {{ $report['mei_pct'] >= 80 ? 'text-warning' : 'text-success' }}">{{ $report['mei_pct'] }}%</div>
            <div class="mt-1 text-xs text-muted-foreground">{{ \App\Domain\Support\Money::format($report['year_revenue_cents']) }} de {{ \App\Domain\Support\Money::format($report['mei_limit_cents']) }}</div>
        </div>
        @endif
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        {{-- Por forma de pagamento --}}
        <section class="rounded-[24px] border border-border bg-card p-5 shadow-sm">
            <h2 class="text-base font-extrabold tracking-tight">Por forma de pagamento</h2>
            <div class="mt-4 space-y-2.5">
                @foreach($paymentMethods as $key => $label)
                    @php
                        $val = (int) ($report['by_method'][$key] ?? 0);
                        $pct = $report['revenue_cents'] > 0 ? round(($val / $report['revenue_cents']) * 100) : 0;
                    @endphp
                    <div class="space-y-1">
                        <div class="flex justify-between text-xs">
                            <span class="font-bold">{{ $label }}</span>
                            <span class="font-extrabold tabular-nums">{{ \App\Domain\Support\Money::format($val) }} ({{ $pct }}%)</span>
                        </div>
                        <div class="h-2 overflow-hidden rounded-[32px] bg-muted">
                            <div class="h-full rounded-[32px] bg-primary" style="width: {{ $pct }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Mais vendidos --}}
        <section class="rounded-[24px] border border-border bg-card p-5 shadow-sm">
            <h2 class="text-base font-extrabold tracking-tight">Produtos mais vendidos</h2>
            @if($report['top_products']->isEmpty())
                <p class="mt-3 text-xs text-muted-foreground">Sem vendas no período selecionado.</p>
            @else
                <ul class="mt-3 divide-y divide-border text-xs">
                    @foreach($report['top_products'] as $item)
                        <li class="flex items-center justify-between py-2.5">
                            <div>
                                <div class="font-bold">{{ $item->product_name }}</div>
                                <div class="text-muted-foreground">{{ $item->total_qty }} unidade(s)</div>
                            </div>
                            <span class="font-extrabold tabular-nums">{{ \App\Domain\Support\Money::format((int) $item->total_cents) }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        {{-- Diferenças de caixa --}}
        <section class="rounded-[24px] border border-border bg-card p-5 shadow-sm">
            <h2 class="text-base font-extrabold tracking-tight">Fechamentos e diferenças de caixa</h2>
            @if($report['cash_differences']->isEmpty())
                <p class="mt-3 text-xs text-muted-foreground">Nenhum caixa fechado no período.</p>
            @else
                <ul class="mt-3 divide-y divide-border text-xs">
                    @foreach($report['cash_differences'] as $c)
                        <li class="flex items-center justify-between py-2.5">
                            <div>
                                <div class="font-bold">Turno #{{ $c->code }} · {{ $c->closed_at?->timezone(config('pos.timezone'))->format('d/m H:i') }}</div>
                                <div class="text-muted-foreground">{{ $c->difference_reason ?: 'Fechamento batido' }}</div>
                            </div>
                            <span class="font-extrabold tabular-nums {{ (int) $c->difference_cents === 0 ? 'text-success' : 'text-destructive' }}">
                                {{ \App\Domain\Support\Money::format((int) $c->difference_cents) }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Estoque baixo --}}
        <section class="rounded-[24px] border border-border bg-card p-5 shadow-sm">
            <h2 class="text-base font-extrabold tracking-tight">Alerta de estoque baixo</h2>
            @if($report['low_stock']->isEmpty())
                <p class="mt-3 text-xs text-success font-semibold">Todos os produtos estão acima do estoque mínimo.</p>
            @else
                <ul class="mt-3 divide-y divide-border text-xs">
                    @foreach($report['low_stock'] as $p)
                        <li class="flex items-center justify-between py-2.5">
                            <span class="font-bold">{{ $p->displayName() }}</span>
                            <span class="rounded-[32px] bg-warning/15 px-2.5 py-0.5 font-bold text-warning">{{ $p->stock_qty }} / mín. {{ $p->min_stock_qty }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</div>
@endsection
