@extends('layouts.app')

@section('title', 'A receber · Point Of Sale')

@section('content')
@php
    use App\Domain\Support\Money;
    use Illuminate\Support\Carbon;
    $filters = [
        'open' => 'Em aberto',
        'overdue' => 'Vencidas',
        'upcoming' => 'A vencer',
        'paid' => 'Pagas',
        'lost' => 'Perdas',
        'all' => 'Todas',
    ];
@endphp
<div
    class="mx-auto max-w-[1100px] space-y-5"
    x-data="{
        settleItem: null,
        method: 'cash',
        creditInstallments: 1,
        lossItem: null,
        openSettle(item) {
            this.settleItem = item;
            this.method = 'cash';
            this.creditInstallments = 1;
        },
        closeSettle() {
            this.settleItem = null;
        },
    }"
>
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-[27px] font-extrabold tracking-tight">A receber</h1>
            <p class="mt-1 text-sm text-muted-foreground">Restos de vendas parciais e fiado. Cada baixa entra no caixa do turno aberto.</p>
        </div>
        <div class="flex flex-wrap items-baseline gap-5 rounded-[16px] border border-border bg-card px-5 py-3.5 shadow-soft">
            <div>
                <div class="text-xs font-bold uppercase tracking-[0.08em] text-muted-foreground">Em aberto</div>
                <div class="mt-0.5 font-mono text-2xl font-extrabold tabular-nums" data-testid="receivables-open-total">{{ Money::format($openCents) }}</div>
                <div class="text-xs text-muted-foreground">{{ $openCount }} {{ $openCount === 1 ? 'parcela' : 'parcelas' }}</div>
            </div>
            @if($overdueCents > 0)
                <div class="border-l border-border pl-5">
                    <div class="text-xs font-bold uppercase tracking-[0.08em] text-destructive">Vencidas</div>
                    <div class="mt-0.5 font-mono text-2xl font-extrabold text-destructive tabular-nums">{{ Money::format($overdueCents) }}</div>
                    <div class="text-xs text-destructive">{{ $overdueCount }} {{ $overdueCount === 1 ? 'parcela' : 'parcelas' }}</div>
                </div>
            @endif
        </div>
    </div>

    @if(! $activeRegister)
        <div class="rounded-[14px] border border-warning/40 bg-warning/10 px-4 py-3 text-sm font-semibold text-warning-text">
            Caixa fechado. <a href="{{ route('cash.index') }}" class="underline">Abra o caixa</a> antes de dar baixa em parcelas.
        </div>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap gap-1.5" role="group" aria-label="Filtrar parcelas por situação">
            @foreach($filters as $key => $label)
                <a
                    href="{{ route('receivables.index', array_filter(['status' => $key, 'q' => $search])) }}"
                    class="inline-flex min-h-11 items-center rounded-[999px] border px-4 text-sm font-bold transition {{ $filter === $key ? 'border-foreground bg-foreground text-background' : 'border-border bg-card text-foreground hover:border-accent-line' }}"
                >{{ $label }}</a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('receivables.index') }}" class="flex w-full gap-2 sm:w-auto">
            <input type="hidden" name="status" value="{{ $filter }}">
            <input
                name="q"
                value="{{ $search }}"
                placeholder="Buscar cliente ou recibo..."
                aria-label="Buscar parcela por cliente ou recibo"
                class="h-11 min-w-0 flex-1 rounded-[12px] border border-border bg-card px-3.5 text-sm sm:w-64"
            >
            <button type="submit" class="h-11 rounded-[12px] border border-input bg-card px-4 text-sm font-bold hover:bg-muted">Buscar</button>
        </form>
    </div>

    <section class="overflow-hidden rounded-[16px] border border-border bg-card shadow-soft" data-testid="receivables-list">
        @if($installments->isEmpty())
            <div class="px-5 py-10 text-center">
                <div class="text-base font-bold">Nenhuma parcela nesta lista</div>
                <p class="mt-1 text-sm text-muted-foreground">Quando uma venda ficar parcial ou fiado, as parcelas aparecem aqui.</p>
            </div>
        @else
            <div class="divide-y divide-border">
                @foreach($installments as $inst)
                    @php
                        $sale = $inst->sale;
                        $dueBr = Carbon::parse($inst->due_date)->format('d/m/Y');
                        $isOverdue = $inst->isOverdue();
                    @endphp
                    <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3.5 sm:px-5" data-testid="receivable-row-{{ $inst->id }}">
                        <div class="w-full min-w-0 sm:w-auto sm:flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-bold text-foreground">{{ $sale->customer_name ?: 'Cliente não informado' }}</span>
                                <a href="{{ route('receipts.show', $sale) }}" class="font-mono text-xs font-bold text-primary-text hover:underline">{{ $sale->formattedCode() }}</a>
                                <span class="rounded-[999px] bg-muted px-2 py-0.5 font-mono text-[11px] font-bold text-muted-foreground">{{ $inst->label() }}</span>
                                @if($inst->isPaid())
                                    <span class="key-badge key-paid"><x-icon name="check" class="h-3.5 w-3.5" />{{ $inst->statusLabel() }}</span>
                                @elseif($isOverdue || $inst->isWrittenOff())
                                    <span class="key-badge key-error"><x-icon name="x" class="h-3.5 w-3.5" />{{ $inst->statusLabel() }}</span>
                                @else
                                    <span class="key-badge key-pending"><x-icon name="clock" class="h-3.5 w-3.5" />{{ $inst->statusLabel() }}</span>
                                @endif
                            </div>
                            <div class="mt-1 text-xs text-muted-foreground">
                                Vencimento <strong class="font-mono text-foreground">{{ $dueBr }}</strong>
                                @if($inst->isPaid())
                                    · Paga em {{ Carbon::parse($inst->paid_at)->timezone(config('pos.timezone'))->format('d/m/Y H:i') }} ({{ $inst->paidMethodLabel() }})
                                @elseif($inst->isWrittenOff())
                                    · Perda: {{ $sale->write_off_reason }}
                                @else
                                    · Saldo da venda: <span class="font-mono font-bold text-foreground">{{ Money::format($sale->balance_cents) }}</span>
                                @endif
                            </div>
                        </div>

                        <div class="flex w-full items-center justify-end gap-3 sm:w-auto">
                            <span class="mr-auto font-mono text-lg font-extrabold tabular-nums">{{ Money::format($inst->amount_cents) }}</span>
                            @if($inst->isPending())
                                @if($sale->canBeWrittenOff() && Gate::allows('write-off-sale'))
                                    <button
                                        type="button"
                                        @click="lossItem = {
                                            action: @js(route('receivables.write-off', $sale)),
                                            customer: @js($sale->customer_name ?: 'Cliente'),
                                            code: @js($sale->formattedCode()),
                                            amount: @js(Money::format($sale->balance_cents)),
                                        }"
                                        data-testid="write-off-btn-{{ $inst->id }}"
                                        class="inline-flex min-h-11 items-center rounded-[12px] px-2 text-sm font-bold text-muted-foreground hover:text-destructive"
                                    >Perda</button>
                                @endif
                                <button
                                    type="button"
                                    @click="openSettle({
                                        id: {{ $inst->id }},
                                        action: @js(route('receivables.settle', $inst)),
                                        customer: @js($sale->customer_name ?: 'Cliente'),
                                        code: @js($sale->formattedCode()),
                                        label: @js($inst->label()),
                                        due: @js($dueBr),
                                        amount: @js(Money::format($inst->amount_cents)),
                                    })"
                                    data-testid="settle-btn-{{ $inst->id }}"
                                    class="inline-flex min-h-11 items-center rounded-[12px] bg-primary px-4 text-sm font-extrabold text-primary-foreground transition hover:bg-primary-hover"
                                >Dar baixa</button>
                            @elseif($inst->isPaid())
                                <a
                                    href="{{ route('receivables.receipt.show', $inst) }}"
                                    data-testid="installment-receipt-link-{{ $inst->id }}"
                                    class="inline-flex min-h-11 items-center rounded-[12px] border border-input bg-background px-3.5 text-sm font-bold hover:bg-muted"
                                >Comprovante</a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
            @if($installments->hasPages())
                <div class="border-t border-border px-5 py-3">{{ $installments->links() }}</div>
            @endif
        @endif
    </section>

    @include('receivables.partials.write-off-dialog')

    {{-- Modal/Sheet de baixa de parcela --}}
    <div
        x-show="settleItem !== null"
        x-transition
        style="display:none"
        class="fixed inset-0 z-50 flex items-end justify-center bg-foreground/40 p-4 pb-24 sm:items-center sm:pb-4"
        @click.self="closeSettle()"
        @keydown.escape.window="closeSettle()"
    >
        <section
            role="dialog"
            aria-modal="true"
            aria-labelledby="settle-title"
            data-testid="settle-dialog"
            class="w-full max-w-md rounded-[16px] border border-border bg-card p-6 shadow-float"
        >
            <div class="flex items-center justify-between gap-2">
                <h2 id="settle-title" class="text-lg font-extrabold tracking-tight">Receber parcela</h2>
                <button type="button" @click="closeSettle()" class="rounded-[10px] px-2.5 py-1 text-sm font-bold text-muted-foreground hover:bg-muted">Fechar</button>
            </div>

            <template x-if="settleItem">
                <form method="POST" :action="settleItem.action" class="mt-4 space-y-4">
                    @csrf
                    <div class="rounded-[12px] bg-background p-3.5 text-sm">
                        <div class="font-bold" x-text="settleItem.customer + ' · ' + settleItem.code"></div>
                        <div class="mt-1 flex items-baseline justify-between">
                            <span class="text-xs text-muted-foreground" x-text="'Parcela ' + settleItem.label + ' · vence ' + settleItem.due"></span>
                            <strong class="font-mono text-xl font-extrabold tabular-nums" x-text="settleItem.amount"></strong>
                        </div>
                    </div>

                    <div>
                        <span class="block text-xs font-extrabold uppercase tracking-[0.08em] text-muted-foreground">Forma de recebimento</span>
                        <div class="mt-2 grid grid-cols-2 gap-2">
                            @foreach($settleMethods as $mKey => $mLabel)
                                <label
                                    :class="method === '{{ $mKey }}' ? 'border-primary bg-accent text-primary-text' : 'border-border bg-card text-foreground hover:border-accent-line'"
                                    class="flex min-h-12 cursor-pointer items-center justify-center rounded-[12px] border text-sm font-extrabold"
                                >
                                    <input type="radio" name="method" value="{{ $mKey }}" x-model="method" class="sr-only">
                                    {{ $mLabel }}
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div x-show="method === 'credit'" style="display:none">
                        <label for="settle_installments" class="block text-xs font-bold text-muted-foreground">Parcelas no cartão</label>
                        <select id="settle_installments" name="installments" x-model="creditInstallments" class="mt-1 h-11 w-full rounded-[10px] border border-input bg-background px-3 font-mono text-sm font-bold">
                            @for($n = 1; $n <= 12; $n++)
                                <option value="{{ $n }}">{{ $n }}x</option>
                            @endfor
                        </select>
                    </div>

                    <button type="submit" data-testid="confirm-settle" class="h-12 w-full rounded-[12px] bg-primary text-sm font-extrabold text-primary-foreground hover:bg-primary-hover">
                        Confirmar recebimento
                    </button>
                </form>
            </template>
        </section>
    </div>
</div>
@endsection
