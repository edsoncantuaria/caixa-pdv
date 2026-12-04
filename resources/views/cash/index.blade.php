@extends('layouts.app')

@section('title', 'Caixa do dia · Point Of Sale')

@section('content')
@php
    use App\Domain\Support\Money;
    $tz = config('pos.timezone');
@endphp
<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">
                @if($active) Fechamento de caixa · Turno #{{ $active->code }} @else Caixa @endif
            </h1>
            <p class="mt-1 text-sm text-muted-foreground">
                {{ auth()->user()->store->name }} · Operador {{ auth()->user()->name }}@if($active) · Aberto às {{ $active->opened_at?->timezone($tz)->format('H:i') }}@endif
            </p>
        </div>
        @if($active)
            <a href="{{ route('pos.index') }}" class="inline-flex h-11 items-center rounded-[8px] border border-input bg-card px-4 text-sm font-semibold hover:bg-muted">Voltar à venda rápida</a>
        @endif
    </div>

    @if(! $active)
        <section class="max-w-xl rounded-[12px] border border-border bg-card p-6 shadow-soft">
            <span class="rounded-[8px] bg-warning/15 px-2.5 py-1 text-xs font-semibold text-warning">Caixa fechado</span>
            <h2 class="mt-3 text-xl font-bold tracking-tight">Abrir novo turno</h2>
            <p class="mt-1 text-sm text-muted-foreground">Conte o dinheiro de troco que está na gaveta e registre a abertura. É a base da conferência no fechamento.</p>

            <form method="POST" action="{{ route('cash.open') }}" class="mt-5 space-y-4">
                @csrf
                <div>
                    <label for="opening_float" class="block text-xs font-semibold">Fundo de troco inicial (R$)</label>
                    <input id="opening_float" name="opening_float" value="{{ old('opening_float', '150,00') }}" required inputmode="decimal" class="mt-1 h-12 w-full rounded-[8px] border border-input bg-background px-3 text-xl font-bold tabular-nums">
                </div>
                <div>
                    <label for="open_notes" class="block text-xs font-semibold">Observação (opcional)</label>
                    <input id="open_notes" name="notes" value="{{ old('notes') }}" placeholder="Ex.: turno da manhã" class="mt-1 h-11 w-full rounded-[8px] border border-input bg-background px-3 text-sm">
                </div>
                <button type="submit" class="h-12 w-full rounded-[8px] bg-primary text-sm font-semibold text-primary-foreground hover:brightness-95">Abrir caixa</button>
            </form>
        </section>
    @else
        @php
            $hideExpected = $active->blind_close && ! auth()->user()->isManagerOrAbove();
            $expectedMap = [];
            $countedInit = [];
            foreach ($paymentMethods as $key => $label) {
                $expectedMap[$key] = (int) ($summary['expected_by_method'][$key] ?? 0);
                $countedInit[$key] = old('counted.'.$key, $hideExpected ? '0,00' : number_format($expectedMap[$key] / 100, 2, ',', ''));
            }
        @endphp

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

        <form
            method="POST"
            action="{{ route('cash.close') }}"
            class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_380px]"
            @submit.prevent="askClose($el)"
            x-data="{
                exp: @js($expectedMap),
                counted: @js($countedInit),
                labels: @js($paymentMethods),
                hide: @js($hideExpected),
                bills: { 200: 0, 100: 0, 50: 0, 20: 0, 10: 0, 5: 0, 2: 0 },
                coins: '',
                reason: @js(old('difference_reason', '')),
                parse(v) { const n = parseFloat(String(v ?? '').replace(/\./g, '').replace(',', '.')); return Number.isFinite(n) ? Math.round(n * 100) : 0; },
                diff(k) { return this.parse(this.counted[k]) - this.exp[k]; },
                get totalDiff() { return Object.keys(this.exp).reduce((s, k) => s + this.diff(k), 0); },
                get totalCounted() { return Object.keys(this.exp).reduce((s, k) => s + this.parse(this.counted[k]), 0); },
                fmt(c) { return window.formatBrl(c); },
                applyBills() {
                    let t = this.parse(this.coins);
                    for (const [d, q] of Object.entries(this.bills)) t += Number(d) * 100 * (parseInt(q) || 0);
                    this.counted.cash = (t / 100).toFixed(2).replace('.', ',');
                },
                get billsTotal() {
                    let t = this.parse(this.coins);
                    for (const [d, q] of Object.entries(this.bills)) t += Number(d) * 100 * (parseInt(q) || 0);
                    return t;
                },
                diffClass(c) { return c === 0 ? 'text-success' : 'text-destructive'; },
                async askClose(f) {
                    const d = this.totalDiff;
                    const text = this.hide
                        ? 'Fechamento cego: a diferença será calculada ao fechar e registrada no histórico.'
                        : (d === 0 ? 'O caixa bateu sem diferença.' : 'Há diferença de ' + this.fmt(d) + ', que será registrada com a justificativa informada.');
                    const ok = await window.posConfirm({
                        title: 'Fechar e travar o caixa #{{ $active->code }}?',
                        text: text + ' O turno entra no histórico e não pode ser reaberto.',
                        confirmLabel: 'Fechar caixa',
                    });
                    if (ok) f.submit();
                },
            }"
        >
            @csrf

            <div class="min-w-0 space-y-6">
                {{-- Conferência esperado x contado --}}
                <section class="overflow-hidden rounded-[12px] border border-border bg-card shadow-soft">
                    <div class="flex items-center justify-between border-b border-border px-5 py-4">
                        <div>
                            <h2 class="text-base font-bold">Conferência por forma de pagamento</h2>
                            <p class="text-xs text-muted-foreground">Digite o valor contado. A diferença aparece na hora. Depois de fechar, o turno fica travado no histórico.</p>
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="bg-background text-left text-xs text-muted-foreground">
                                    <th class="px-5 py-2.5 font-medium">Forma</th>
                                    <th class="px-3 py-2.5 text-right font-medium">Esperado</th>
                                    <th class="px-3 py-2.5 text-right font-medium">Contado</th>
                                    <th class="px-5 py-2.5 text-right font-medium">Diferença</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border">
                                @foreach($paymentMethods as $key => $label)
                                    <tr>
                                        <td class="px-5 py-3 font-semibold">{{ $label }}</td>
                                        <td class="px-3 py-3 text-right tabular-nums text-muted-foreground">
                                            @if($hideExpected) — @else <span x-text="fmt(exp['{{ $key }}'])"></span> @endif
                                        </td>
                                        <td class="px-3 py-3 text-right">
                                            <input
                                                name="counted[{{ $key }}]"
                                                x-model="counted['{{ $key }}']"
                                                inputmode="decimal"
                                                aria-label="Valor contado em {{ $label }}"
                                                class="h-10 w-32 rounded-[8px] border border-input bg-background px-3 text-right text-sm font-semibold tabular-nums"
                                            >
                                        </td>
                                        <td class="px-5 py-3 text-right font-semibold tabular-nums">
                                            @if($hideExpected) — @else <span :class="diffClass(diff('{{ $key }}'))" x-text="fmt(diff('{{ $key }}'))"></span> @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>

                {{-- Contagem de cédulas e moedas --}}
                <details class="rounded-[12px] border border-border bg-card shadow-soft">
                    <summary class="flex cursor-pointer list-none items-center justify-between px-5 py-4 text-base font-bold">
                        <span>Contar cédulas e moedas <span class="ml-2 text-xs font-medium text-muted-foreground">preenche o dinheiro contado</span></span>
                        <span class="text-sm font-semibold tabular-nums text-muted-foreground" x-text="fmt(billsTotal)"></span>
                    </summary>
                    <div class="grid grid-cols-2 gap-3 border-t border-border px-5 py-4 sm:grid-cols-4">
                        <template x-for="d in [200, 100, 50, 20, 10, 5, 2]" :key="d">
                            <label class="block text-xs font-medium text-muted-foreground">
                                <span x-text="'Notas de R$ ' + d"></span>
                                <input type="number" min="0" inputmode="numeric" x-model.number="bills[d]" @input="applyBills()" class="mt-1 h-11 w-full rounded-[8px] border border-input bg-background px-3 text-base font-semibold text-foreground tabular-nums">
                            </label>
                        </template>
                        <label class="block text-xs font-medium text-muted-foreground">
                            Moedas (total R$)
                            <input x-model="coins" @input="applyBills()" inputmode="decimal" placeholder="0,00" class="mt-1 h-11 w-full rounded-[8px] border border-input bg-background px-3 text-base font-semibold text-foreground tabular-nums">
                        </label>
                    </div>
                </details>

                {{-- Justificativa --}}
                <section class="rounded-[12px] border border-border bg-card p-5 shadow-soft">
                    <label for="difference_reason" class="block text-base font-bold">Justificativa da diferença</label>
                    <p class="mt-0.5 text-xs text-muted-foreground">Obrigatória quando o total não bate em R$ 0,00. Fica registrada para auditoria.</p>
                    <textarea id="difference_reason" name="difference_reason" rows="3" x-model="reason" placeholder="Ex.: faltaram R$ 4,00 em moedas no troco da manhã" class="mt-3 w-full rounded-[8px] border border-input bg-background p-3 text-sm"></textarea>
                </section>

                {{-- Sangria e suprimento --}}
                <section class="rounded-[12px] border border-border bg-card p-5 shadow-soft">
                    <h2 class="text-base font-bold">Sangria e suprimento</h2>
                    <p class="mt-0.5 text-xs text-muted-foreground">Toda entrada ou retirada de dinheiro da gaveta entra no esperado, com motivo.</p>
                    <div class="mt-4 grid gap-3 sm:grid-cols-2">
                        <div>
                            <label for="mov_type" class="block text-xs font-semibold">Tipo</label>
                            <select id="mov_type" form="movement-form" name="type" class="mt-1 h-11 w-full rounded-[8px] border border-input bg-background px-3 text-sm font-semibold">
                                <option value="withdrawal">Sangria (retirar)</option>
                                <option value="supply">Suprimento (colocar troco)</option>
                            </select>
                        </div>
                        <div>
                            <label for="mov_amount" class="block text-xs font-semibold">Valor (R$)</label>
                            <input id="mov_amount" form="movement-form" name="amount" required inputmode="decimal" placeholder="50,00" class="mt-1 h-11 w-full rounded-[8px] border border-input bg-background px-3 text-sm font-semibold tabular-nums">
                        </div>
                        <div>
                            <label for="mov_reason" class="block text-xs font-semibold">Motivo</label>
                            <input id="mov_reason" form="movement-form" name="reason" required placeholder="Ex.: depósito no cofre" class="mt-1 h-11 w-full rounded-[8px] border border-input bg-background px-3 text-sm">
                        </div>
                        <div>
                            <label for="mov_dest" class="block text-xs font-semibold">Destino ou origem (opcional)</label>
                            <input id="mov_dest" form="movement-form" name="destination_or_origin" placeholder="Ex.: cofre, banco" class="mt-1 h-11 w-full rounded-[8px] border border-input bg-background px-3 text-sm">
                        </div>
                    </div>
                    <button type="submit" form="movement-form" class="mt-4 h-11 rounded-[8px] border border-input bg-background px-4 text-sm font-semibold hover:bg-muted">Registrar movimentação</button>

                    <div class="mt-5 border-t border-border pt-4">
                        <h3 class="text-xs font-semibold text-muted-foreground">Movimentações deste turno</h3>
                        @if($movements->isEmpty())
                            <p class="mt-2 text-sm text-muted-foreground">Nenhuma sangria ou suprimento registrado ainda.</p>
                        @else
                            <ul class="mt-2 divide-y divide-border">
                                @foreach($movements as $m)
                                    <li class="flex items-center justify-between py-2.5 text-sm">
                                        <div>
                                            <span class="font-semibold {{ $m->type === 'withdrawal' ? 'text-destructive' : 'text-success' }}">{{ $m->type === 'withdrawal' ? 'Sangria' : 'Suprimento' }}</span>
                                            <span>· {{ $m->reason }}</span>
                                            <div class="text-xs text-muted-foreground">{{ $m->user->name ?? '-' }} · {{ \Illuminate\Support\Carbon::parse($m->created_at)->timezone($tz)->format('H:i') }}</div>
                                        </div>
                                        <span class="font-semibold tabular-nums">{{ Money::format($m->amount_cents) }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </section>
            </div>

            {{-- Fita do fechamento (prévia ao vivo) --}}
            <aside class="space-y-4 xl:sticky xl:top-5">
                <div class="relative rounded-[4px] border border-border bg-card px-6 py-6 font-mono text-[13px] leading-6 shadow-float" aria-label="Prévia da fita de fechamento">
                    <div class="text-center">
                        <div class="font-bold uppercase">{{ auth()->user()->store->name }}</div>
                        <div class="font-bold">FECHAMENTO · TURNO #{{ $active->code }}</div>
                        <div class="text-muted-foreground">{{ now()->timezone($tz)->format('d/m/Y \à\s H:i') }}</div>
                        <div class="text-muted-foreground">Operador: {{ auth()->user()->name }}</div>
                    </div>
                    <div class="my-3 border-t border-dashed border-input"></div>
                    <div class="flex justify-between"><span>Fundo inicial</span><span>{{ Money::format($summary['opening_float_cents']) }}</span></div>
                    <div class="flex justify-between"><span>Total de vendas</span><span>{{ Money::format($summary['gross_sales_cents']) }}</span></div>
                    <div class="flex justify-between"><span>Sangrias</span><span>−{{ Money::format($summary['withdrawals_cents']) }}</span></div>
                    <div class="flex justify-between"><span>Suprimentos</span><span>{{ Money::format($summary['supplies_cents']) }}</span></div>
                    <div class="my-3 border-t border-dashed border-input"></div>
                    <div class="font-bold">CONFERÊNCIA CONTADO{{ $hideExpected ? '' : ' / ESPERADO' }}</div>
                    @foreach($paymentMethods as $key => $label)
                        <div class="flex justify-between text-muted-foreground">
                            <span>{{ $label }}</span>
                            <span><span x-text="fmt(parse(counted['{{ $key }}']))"></span>@if(! $hideExpected) / <span x-text="fmt(exp['{{ $key }}'])"></span>@endif</span>
                        </div>
                    @endforeach
                    <div class="my-3 border-t border-dashed border-input"></div>
                    <div class="flex items-baseline justify-between font-bold">
                        <span>DIFERENÇA TOTAL</span>
                        @if($hideExpected)
                            <span class="text-muted-foreground">—</span>
                        @else
                            <span data-testid="total-diff" :class="diffClass(totalDiff)" x-text="fmt(totalDiff)"></span>
                        @endif
                    </div>
                    <p x-show="reason" class="mt-2 text-xs italic text-muted-foreground" x-text="'“' + reason + '”'" style="display:none"></p>
                    <div class="my-3 border-t border-dashed border-input"></div>
                    <p class="text-center text-[11px] text-muted-foreground">Comprovante interno · não é documento fiscal</p>
                </div>

                <button type="submit" class="flex h-14 w-full items-center justify-center rounded-[12px] bg-primary text-base font-semibold text-primary-foreground hover:brightness-95">
                    Fechar e travar caixa #{{ $active->code }}
                </button>
                <p class="text-center text-xs text-muted-foreground">Fechar é definitivo: o turno entra no histórico imutável.</p>
            </aside>
        </form>
        <form id="movement-form" method="POST" action="{{ route('cash.movement') }}" class="hidden">@csrf</form>
    @endif

    {{-- Histórico imutável de caixas fechados --}}
    <section class="rounded-[12px] border border-border bg-card p-5 shadow-soft">
        <h2 class="text-base font-bold">Histórico de caixas fechados</h2>
        @if($history->isEmpty())
            <p class="mt-2 text-sm text-muted-foreground">Nenhum caixa fechado ainda.</p>
        @else
            <div class="mt-4 overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-border text-muted-foreground">
                            <th class="py-2 pr-3 font-bold">Turno</th>
                            <th class="py-2 pr-3 font-bold">Fechamento</th>
                            <th class="py-2 pr-3 font-bold">Operador</th>
                            <th class="py-2 pr-3 text-right font-bold">Esperado (dinheiro)</th>
                            <th class="py-2 pr-3 text-right font-bold">Contado</th>
                            <th class="py-2 pr-3 text-right font-bold">Diferença</th>
                            <th class="py-2 font-bold">Justificativa</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @foreach($history as $h)
                            <tr>
                                <td class="py-3 pr-3 font-bold">#{{ $h->code }}</td>
                                <td class="py-3 pr-3">{{ $h->closed_at?->timezone(config('pos.timezone'))->format('d/m/Y H:i') }}</td>
                                <td class="py-3 pr-3">{{ $h->closedBy->name ?? '-' }}</td>
                                <td class="py-3 pr-3 text-right tabular-nums">{{ \App\Domain\Support\Money::format((int) $h->expected_cash_cents) }}</td>
                                <td class="py-3 pr-3 text-right tabular-nums">{{ \App\Domain\Support\Money::format((int) $h->counted_cash_cents) }}</td>
                                <td class="py-3 pr-3 text-right font-bold tabular-nums {{ (int) $h->difference_cents === 0 ? 'text-success' : 'text-destructive' }}">
                                    {{ \App\Domain\Support\Money::format((int) $h->difference_cents) }}
                                </td>
                                <td class="py-3 text-muted-foreground">{{ $h->difference_reason ?: 'Batido' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $history->links() }}</div>
        @endif
    </section>
</div>
@endsection
