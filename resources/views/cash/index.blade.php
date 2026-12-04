@extends('layouts.app')

@section('title', 'Caixa do dia · Point Of Sale')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight">Caixa do dia</h1>
            <p class="text-xs text-muted-foreground">Abertura, sangria, suprimento, conferência esperado × contado e histórico imutável.</p>
        </div>
        @if($active)
            <a href="{{ route('pos.index') }}" class="inline-flex h-10 items-center rounded-[32px] bg-primary px-5 text-xs font-bold text-primary-foreground hover:opacity-95">
                Ir para Venda rápida →
            </a>
        @endif
    </div>

    @if(! $active)
        <section class="max-w-xl rounded-[24px] border border-border bg-card p-6 shadow-sm">
            <span class="rounded-[32px] bg-warning/15 px-3 py-1 text-xs font-bold text-warning">Caixa fechado</span>
            <h2 class="mt-3 text-xl font-extrabold tracking-tight">Abrir novo turno de caixa</h2>
            <p class="mt-1 text-sm text-muted-foreground">Conte o dinheiro de troco na gaveta e registre a abertura.</p>

            <form method="POST" action="{{ route('cash.open') }}" class="mt-5 space-y-4">
                @csrf
                <div>
                    <label for="opening_float" class="block text-xs font-bold">Fundo de troco inicial (R$)</label>
                    <input id="opening_float" name="opening_float" value="{{ old('opening_float', '150,00') }}" required class="mt-1 h-11 w-full rounded-[6px] border border-input bg-background px-3 text-base font-extrabold tabular-nums">
                </div>
                <div>
                    <label for="open_notes" class="block text-xs font-bold">Observação (opcional)</label>
                    <input id="open_notes" name="notes" value="{{ old('notes') }}" placeholder="Ex.: Turno da manhã" class="mt-1 h-10 w-full rounded-[6px] border border-input bg-background px-3 text-sm">
                </div>
                <button type="submit" class="h-11 w-full rounded-[6px] bg-primary text-sm font-bold text-primary-foreground hover:opacity-95">
                    Abrir caixa
                </button>
            </form>
        </section>
    @else
        {{-- KPIs do turno aberto (Relatório X) --}}
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-[24px] border border-border bg-card p-5 shadow-sm">
                <div class="text-xs font-bold text-muted-foreground">Turno #{{ $active->code }} · Aberto</div>
                <div class="mt-2 text-2xl font-extrabold tracking-tight text-primary-text tabular-nums">{{ \App\Domain\Support\Money::format($summary['gross_sales_cents']) }}</div>
                <div class="mt-1 text-xs text-muted-foreground">{{ $summary['sales_count'] }} venda(s) · {{ $summary['cancelled_count'] }} cancelada(s)</div>
            </div>
            <div class="rounded-[24px] border border-border bg-card p-5 shadow-sm">
                <div class="text-xs font-bold text-muted-foreground">Dinheiro esperado na gaveta</div>
                <div class="mt-2 text-2xl font-extrabold tracking-tight tabular-nums">
                    {{ $active->blind_close && ! auth()->user()->isManagerOrAbove() ? 'Oculto (modo cego)' : \App\Domain\Support\Money::format($summary['expected_cash_cents']) }}
                </div>
                <div class="mt-1 text-xs text-muted-foreground">Fundo {{ \App\Domain\Support\Money::format($summary['opening_float_cents']) }}</div>
            </div>
            <div class="rounded-[24px] border border-border bg-card p-5 shadow-sm">
                <div class="text-xs font-bold text-muted-foreground">Suprimentos</div>
                <div class="mt-2 text-2xl font-extrabold tracking-tight text-success tabular-nums">{{ \App\Domain\Support\Money::format($summary['supplies_cents']) }}</div>
                <div class="mt-1 text-xs text-muted-foreground">Entradas de troco</div>
            </div>
            <div class="rounded-[24px] border border-border bg-card p-5 shadow-sm">
                <div class="text-xs font-bold text-muted-foreground">Sangrias</div>
                <div class="mt-2 text-2xl font-extrabold tracking-tight text-destructive tabular-nums">{{ \App\Domain\Support\Money::format($summary['withdrawals_cents']) }}</div>
                <div class="mt-1 text-xs text-muted-foreground">Retiradas da gaveta</div>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            {{-- Sangria e Suprimento --}}
            <section class="rounded-[24px] border border-border bg-card p-6 shadow-sm">
                <h2 class="text-lg font-extrabold tracking-tight">Sangria e suprimento</h2>
                <p class="mt-1 text-xs text-muted-foreground">Registre toda entrada ou retirada de dinheiro da gaveta com motivo.</p>

                <form method="POST" action="{{ route('cash.movement') }}" class="mt-4 space-y-3">
                    @csrf
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="mov_type" class="block text-xs font-bold">Tipo</label>
                            <select id="mov_type" name="type" class="mt-1 h-10 w-full rounded-[6px] border border-input bg-background px-3 text-sm font-semibold">
                                <option value="withdrawal">Sangria (retirar)</option>
                                <option value="supply">Suprimento (colocar troco)</option>
                            </select>
                        </div>
                        <div>
                            <label for="mov_amount" class="block text-xs font-bold">Valor (R$)</label>
                            <input id="mov_amount" name="amount" required placeholder="50,00" class="mt-1 h-10 w-full rounded-[6px] border border-input bg-background px-3 text-sm font-bold">
                        </div>
                    </div>
                    <div>
                        <label for="mov_reason" class="block text-xs font-bold">Motivo</label>
                        <input id="mov_reason" name="reason" required placeholder="Ex.: Depósito no cofre ou compra de gelo" class="mt-1 h-10 w-full rounded-[6px] border border-input bg-background px-3 text-sm">
                    </div>
                    <div>
                        <label for="mov_dest" class="block text-xs font-bold">Destino ou origem (opcional)</label>
                        <input id="mov_dest" name="destination_or_origin" placeholder="Ex.: Cofre, banco, fornecedor" class="mt-1 h-10 w-full rounded-[6px] border border-input bg-background px-3 text-sm">
                    </div>
                    <button type="submit" class="h-10 rounded-[6px] border border-input bg-background px-4 text-xs font-bold hover:bg-muted">
                        Registrar movimentação
                    </button>
                </form>

                <div class="mt-5 border-t border-border pt-4">
                    <h3 class="text-xs font-bold text-muted-foreground">Movimentações deste turno</h3>
                    @if($movements->isEmpty())
                        <p class="mt-2 text-xs text-muted-foreground">Nenhuma sangria ou suprimento registrado ainda.</p>
                    @else
                        <ul class="mt-2 space-y-2">
                            @foreach($movements as $m)
                                <li class="flex items-center justify-between rounded-[12px] bg-background px-3 py-2 text-xs">
                                    <div>
                                        <span class="font-bold {{ $m->type === 'withdrawal' ? 'text-destructive' : 'text-success' }}">
                                            {{ $m->type === 'withdrawal' ? 'Sangria' : 'Suprimento' }}
                                        </span>
                                        <span class="text-foreground">· {{ $m->reason }}</span>
                                        <div class="text-[11px] text-muted-foreground">{{ $m->user->name ?? '-' }} · {{ \Illuminate\Support\Carbon::parse($m->created_at)->timezone(config('pos.timezone'))->format('H:i') }}</div>
                                    </div>
                                    <span class="font-extrabold tabular-nums">{{ \App\Domain\Support\Money::format($m->amount_cents) }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </section>

            {{-- Fechamento com conferência esperado x contado --}}
            <section class="rounded-[24px] border border-border bg-card p-6 shadow-sm">
                <h2 class="text-lg font-extrabold tracking-tight">Fechar caixa (conferência Z)</h2>
                <p class="mt-1 text-xs text-muted-foreground">Informe os valores contados por forma de pagamento. Após fechar, o turno fica travado no histórico.</p>

                <form method="POST" action="{{ route('cash.close') }}" class="mt-4 space-y-3">
                    @csrf
                    <div class="space-y-2.5">
                        @foreach($paymentMethods as $key => $label)
                            @php
                                $expectedVal = (int) ($summary['expected_by_method'][$key] ?? 0);
                                $hideExpected = $active->blind_close && ! auth()->user()->isManagerOrAbove();
                            @endphp
                            <div class="grid grid-cols-[1fr_110px_120px] items-center gap-2 rounded-[12px] bg-background px-3 py-2 text-xs">
                                <span class="font-bold">{{ $label }}</span>
                                <span class="text-right text-muted-foreground tabular-nums">
                                    {{ $hideExpected ? '—' : 'Esp. '.\App\Domain\Support\Money::format($expectedVal, false) }}
                                </span>
                                <input
                                    name="counted[{{ $key }}]"
                                    aria-label="Valor contado em {{ $label }}"
                                    value="{{ old('counted.'.$key, $hideExpected ? '0,00' : number_format($expectedVal / 100, 2, ',', '')) }}"
                                    class="h-9 rounded-[6px] border border-input bg-card px-2.5 text-right text-xs font-extrabold tabular-nums"
                                >
                            </div>
                        @endforeach
                    </div>

                    <div>
                        <label for="difference_reason" class="block text-xs font-bold">Justificativa de diferença (obrigatória se não bater em R$ 0,00)</label>
                        <textarea id="difference_reason" name="difference_reason" rows="2" placeholder="Explique eventual sobra ou falta na conferência..." class="mt-1 w-full rounded-[6px] border border-input bg-background p-2.5 text-xs">{{ old('difference_reason') }}</textarea>
                    </div>

                    <button type="submit" class="h-11 w-full rounded-[6px] bg-primary text-sm font-bold text-primary-foreground hover:opacity-95">
                        Confirmar e fechar caixa #{{ $active->code }}
                    </button>
                </form>
            </section>
        </div>
    @endif

    {{-- Histórico imutável de caixas fechados --}}
    <section class="rounded-[24px] border border-border bg-card p-6 shadow-sm">
        <h2 class="text-lg font-extrabold tracking-tight">Histórico de caixas fechados</h2>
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
                                <td class="py-3 pr-3 font-extrabold">#{{ $h->code }}</td>
                                <td class="py-3 pr-3">{{ $h->closed_at?->timezone(config('pos.timezone'))->format('d/m/Y H:i') }}</td>
                                <td class="py-3 pr-3">{{ $h->closedBy->name ?? '-' }}</td>
                                <td class="py-3 pr-3 text-right tabular-nums">{{ \App\Domain\Support\Money::format((int) $h->expected_cash_cents) }}</td>
                                <td class="py-3 pr-3 text-right tabular-nums">{{ \App\Domain\Support\Money::format((int) $h->counted_cash_cents) }}</td>
                                <td class="py-3 pr-3 text-right font-extrabold tabular-nums {{ (int) $h->difference_cents === 0 ? 'text-success' : 'text-destructive' }}">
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
