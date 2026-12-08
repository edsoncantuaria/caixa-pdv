@extends('layouts.app')

@section('title', 'Relatórios · Point Of Sale')

@section('content')
@php
    use App\Domain\Support\Money;
    $today = now()->format('Y-m-d');
    $presets = [
        'Hoje' => [$today, $today],
        '7 dias' => [now()->subDays(6)->format('Y-m-d'), $today],
        '30 dias' => [now()->subDays(29)->format('Y-m-d'), $today],
        'Este mês' => [now()->startOfMonth()->format('Y-m-d'), $today],
    ];
    $maxDay = max(1, collect($report['daily'])->max('cents'));
    $days = count($report['daily']);
@endphp
<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">Relatórios</h1>
            <p class="mt-1 text-sm text-muted-foreground">{{ \Illuminate\Support\Carbon::parse($from)->format('d/m/Y') }} a {{ \Illuminate\Support\Carbon::parse($to)->format('d/m/Y') }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('reports.csv', ['de' => $from, 'ate' => $to]) }}" class="inline-flex h-10 items-center rounded-[8px] border border-input bg-card px-4 text-sm font-semibold hover:bg-muted">Exportar CSV</a>
            <a href="{{ route('reports.pdf', ['de' => $from, 'ate' => $to]) }}" target="_blank" class="inline-flex h-10 items-center rounded-[8px] bg-primary px-4 text-sm font-semibold text-primary-foreground transition-[filter] hover:brightness-95">Exportar PDF</a>
        </div>
    </div>

    <form method="GET" class="flex flex-wrap items-center gap-2">
        @foreach($presets as $label => [$pf, $pt])
            <a href="{{ route('reports.index', ['de' => $pf, 'ate' => $pt]) }}" class="inline-flex h-10 items-center rounded-[999px] border px-4 text-sm font-semibold {{ $from === $pf && $to === $pt ? 'border-foreground bg-foreground text-background' : 'border-border bg-card hover:bg-muted' }}">{{ $label }}</a>
        @endforeach
        <span class="mx-1 hidden h-6 w-px bg-border sm:block"></span>
        <label class="sr-only" for="de">De</label>
        <input id="de" name="de" type="date" value="{{ $from }}" class="h-10 rounded-[8px] border border-input bg-card px-3 text-sm">
        <span class="text-sm text-muted-foreground">até</span>
        <label class="sr-only" for="ate">Até</label>
        <input id="ate" name="ate" type="date" value="{{ $to }}" class="h-10 rounded-[8px] border border-input bg-card px-3 text-sm">
        <button type="submit" class="h-10 rounded-[8px] border border-input bg-card px-4 text-sm font-semibold hover:bg-muted">Aplicar</button>
    </form>

    {{-- Faturamento + série diária --}}
    <section class="rounded-[12px] border border-border bg-card p-6 shadow-soft">
        <div class="flex flex-wrap items-end justify-between gap-6">
            <div>
                <div class="text-sm font-medium text-muted-foreground">Vendido no período</div>
                <div class="mt-1 text-4xl font-bold tracking-tight tabular-nums">{{ Money::format($report['revenue_cents']) }}</div>
            </div>
            <dl class="flex flex-wrap gap-x-8 gap-y-3 text-sm">
                <div><dt class="text-muted-foreground">Recebido no período</dt><dd class="text-xl font-bold text-success-text tabular-nums">{{ Money::format($report['received_cents']) }}</dd></div>
                <div>
                    <dt class="text-muted-foreground"><a href="{{ route('receivables.index') }}" class="hover:underline">A receber (aberto)</a></dt>
                    <dd class="text-xl font-bold tabular-nums {{ $report['receivable_overdue_cents'] > 0 ? 'text-destructive' : '' }}">{{ Money::format($report['receivable_open_cents']) }}</dd>
                </div>
                @if($report['written_off_cents'] > 0)
                    <div><dt class="text-muted-foreground">Perdas no período</dt><dd class="text-xl font-bold text-destructive tabular-nums" data-testid="report-written-off">{{ Money::format($report['written_off_cents']) }}</dd></div>
                @endif
                <div><dt class="text-muted-foreground">Vendas</dt><dd class="text-xl font-bold tabular-nums">{{ $report['sales_count'] }}@if($report['partial_sales_count'] > 0)<span class="ml-1 text-xs font-semibold text-warning-text">({{ $report['partial_sales_count'] }} parcial)</span>@endif</dd></div>
                <div><dt class="text-muted-foreground">Ticket médio</dt><dd class="text-xl font-bold tabular-nums">{{ Money::format($report['avg_ticket_cents']) }}</dd></div>
                <div><dt class="text-muted-foreground">Canceladas</dt><dd class="text-xl font-bold tabular-nums {{ $report['cancelled_count'] > 0 ? 'text-destructive' : '' }}">{{ $report['cancelled_count'] }}</dd></div>
            </dl>
        </div>

        <div class="mt-6" role="img" aria-label="Faturamento por dia no período">
            @if($days <= 14)
                <div class="flex h-48 items-end gap-2">
                    @foreach($report['daily'] as $d)
                        <div class="flex h-full min-w-0 max-w-24 flex-1 flex-col justify-end text-center">
                            <div class="mb-1 truncate text-[11px] font-semibold tabular-nums text-foreground">{{ $d['cents'] > 0 ? Money::format($d['cents']) : '' }}</div>
                            <div class="w-full rounded-t-[3px] {{ $d['cents'] > 0 ? 'bg-primary' : 'bg-muted' }}" style="height: {{ $d['cents'] > 0 ? max(4, round($d['cents'] / $maxDay * 78)) : 2 }}%"></div>
                            <div class="mt-2 text-xs text-muted-foreground">{{ $d['label'] }}</div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="flex h-40 items-end gap-1">
                    @foreach($report['daily'] as $d)
                        <div class="group relative flex h-full min-w-0 flex-1 items-end">
                            <div class="w-full rounded-t-[3px] {{ $d['cents'] > 0 ? 'bg-primary' : 'bg-muted' }}" style="height: {{ $d['cents'] > 0 ? max(4, round($d['cents'] / $maxDay * 100)) : 3 }}%"></div>
                            <div class="pointer-events-none absolute bottom-full left-1/2 z-10 mb-1 hidden -translate-x-1/2 whitespace-nowrap rounded-[6px] bg-foreground px-2 py-1 text-xs font-medium text-background group-hover:block">{{ $d['label'] }} · {{ Money::format($d['cents']) }}</div>
                        </div>
                    @endforeach
                </div>
                <div class="mt-2 flex justify-between text-xs text-muted-foreground">
                    <span>{{ $report['daily'][0]['label'] ?? '' }}</span>
                    <span>{{ $report['daily'][$days - 1]['label'] ?? '' }}</span>
                </div>
            @endif
        </div>
    </section>

    @if($store->mei_enabled)
    <section class="rounded-[12px] border border-border bg-card p-5 shadow-soft">
        <div class="flex flex-wrap items-baseline justify-between gap-2">
            <h2 class="text-base font-bold tracking-tight">Limite anual MEI ({{ now()->year }})</h2>
            <span class="text-sm tabular-nums text-muted-foreground">{{ Money::format($report['year_revenue_cents']) }} de {{ Money::format($report['mei_limit_cents']) }}</span>
        </div>
        <div class="mt-3 h-2.5 overflow-hidden rounded-full bg-muted" role="progressbar" aria-valuenow="{{ min(100, $report['mei_pct']) }}" aria-valuemin="0" aria-valuemax="100" aria-label="Uso do limite anual MEI">
            <div class="h-full rounded-full {{ $report['mei_pct'] >= 80 ? 'bg-warning' : 'bg-success' }}" style="width: {{ max(1, min(100, $report['mei_pct'])) }}%"></div>
        </div>
        <p class="mt-2 text-xs text-muted-foreground">{{ $report['mei_pct'] }}% do limite usado. {{ $report['mei_pct'] >= 80 ? 'Perto do teto: vale conversar com seu contador.' : 'Dentro do limite.' }}</p>
    </section>
    @endif

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="rounded-[12px] border border-border bg-card p-5 shadow-soft">
            <h2 class="text-base font-bold tracking-tight">Por forma de pagamento</h2>
            <div class="mt-4 space-y-3.5">
                @foreach($paymentMethods as $key => $label)
                    @php
                        $val = (int) ($report['by_method'][$key] ?? 0);
                        $pct = $report['received_cents'] > 0 ? round(($val / $report['received_cents']) * 100) : 0;
                    @endphp
                    <div>
                        <div class="flex justify-between text-sm">
                            <span class="font-semibold">{{ $label }}</span>
                            <span class="tabular-nums"><span class="font-semibold">{{ Money::format($val) }}</span> <span class="text-muted-foreground">· {{ $pct }}%</span></span>
                        </div>
                        <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-muted"><div class="h-full rounded-full bg-primary" style="width: {{ $pct }}%"></div></div>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="rounded-[12px] border border-border bg-card p-5 shadow-soft">
            <h2 class="text-base font-bold tracking-tight">Mais vendidos</h2>
            @if($report['top_products']->isEmpty())
                <p class="mt-3 text-sm text-muted-foreground">Sem vendas no período selecionado.</p>
            @else
                <ol class="mt-3 divide-y divide-border text-sm">
                    @foreach($report['top_products'] as $i => $item)
                        <li class="flex items-center gap-3 py-2.5">
                            <span class="w-5 text-right font-mono text-xs text-muted-foreground">{{ $i + 1 }}</span>
                            <div class="min-w-0 flex-1">
                                <div class="truncate font-semibold">{{ $item->product_name }}</div>
                                <div class="text-xs text-muted-foreground">{{ $item->total_qty }} {{ (int) $item->total_qty === 1 ? 'unidade' : 'unidades' }}</div>
                            </div>
                            <span class="font-semibold tabular-nums">{{ Money::format((int) $item->total_cents) }}</span>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>

        <section class="rounded-[12px] border border-border bg-card p-5 shadow-soft">
            <h2 class="text-base font-bold tracking-tight">Fechamentos de caixa</h2>
            @if($report['cash_differences']->isEmpty())
                <p class="mt-3 text-sm text-muted-foreground">Nenhum caixa fechado no período.</p>
            @else
                <ul class="mt-3 divide-y divide-border text-sm">
                    @foreach($report['cash_differences'] as $c)
                        <li class="flex items-center justify-between gap-3 py-2.5">
                            <div class="min-w-0">
                                <div class="font-semibold">Turno #{{ $c->code }} <span class="font-normal text-muted-foreground">· {{ $c->closed_at?->timezone(config('pos.timezone'))->format('d/m H:i') }}</span></div>
                                <div class="truncate text-xs text-muted-foreground">{{ $c->difference_reason ?: 'Fechamento batido' }}</div>
                            </div>
                            <span class="font-semibold tabular-nums {{ (int) $c->difference_cents === 0 ? 'text-success' : 'text-destructive' }}">{{ Money::format((int) $c->difference_cents) }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="rounded-[12px] border border-border bg-card p-5 shadow-soft">
            <h2 class="text-base font-bold tracking-tight">Estoque baixo</h2>
            @if($report['low_stock']->isEmpty())
                <p class="mt-3 text-sm font-semibold text-success">Todos os produtos estão acima do mínimo.</p>
            @else
                <ul class="mt-3 divide-y divide-border text-sm">
                    @foreach($report['low_stock'] as $p)
                        <li class="flex items-center justify-between gap-3 py-2.5">
                            <span class="min-w-0 truncate font-semibold">{{ $p->displayName() }}</span>
                            <span class="shrink-0 rounded-[999px] bg-warning/15 px-2.5 py-0.5 text-xs font-semibold text-warning-text">{{ $p->stock_qty }} · mín. {{ $p->min_stock_qty }}</span>
                        </li>
                    @endforeach
                </ul>
                <a href="{{ route('products.index', ['baixo' => 1]) }}" class="mt-3 inline-block text-sm font-semibold text-primary-text hover:underline">Ver no estoque</a>
            @endif
        </section>
    </div>
</div>
@endsection
