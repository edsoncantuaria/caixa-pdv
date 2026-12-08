@extends('layouts.app')

@section('title', 'Vendas e recibos · Point Of Sale')

@section('content')
<div class="mx-auto max-w-[1100px] space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-[27px] font-extrabold tracking-tight">Vendas e recibos</h1>
            <p class="mt-1 text-sm text-muted-foreground">Consulte vendas, imprima segunda via térmica/PDF ou compartilhe por link.</p>
        </div>
        <a href="{{ route('pos.index') }}" class="inline-flex h-12 items-center rounded-[12px] bg-primary px-5 text-sm font-extrabold text-primary-foreground hover:bg-primary-hover">Nova venda</a>
    </div>

    <form method="GET" class="flex flex-wrap gap-2">
        <input name="q" value="{{ $search }}" placeholder="Buscar nº do recibo ou cliente..." aria-label="Buscar venda" class="h-12 w-64 rounded-[12px] border border-border bg-card px-3.5 text-sm">
        <select name="status" aria-label="Filtrar por status" class="h-12 rounded-[12px] border border-border bg-card px-3 text-sm font-bold">
            <option value="">Todos os status</option>
            <option value="completed" @selected($status === 'completed')>Quitadas</option>
            <option value="partial" @selected($status === 'partial')>Parciais</option>
            <option value="written_off" @selected($status === 'written_off')>Encerradas por perda</option>
            <option value="cancelled" @selected($status === 'cancelled')>Canceladas</option>
        </select>
        <button type="submit" class="h-12 rounded-[12px] border border-input bg-card px-4 text-sm font-bold hover:bg-muted">Filtrar</button>
    </form>

    <section class="overflow-hidden rounded-[16px] border border-border bg-card shadow-soft">
        @if($sales->isEmpty())
            <div class="py-8 text-center">
                <div class="text-base font-bold">Nenhuma venda registrada</div>
                <p class="mt-1 text-sm text-muted-foreground">Abra o caixa e faça sua primeira venda para emitir recibos.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-border text-xs text-muted-foreground">
                            <th class="px-5 py-3 font-bold">Recibo</th>
                            <th class="px-3 py-3 font-bold">Data / Hora</th>
                            <th class="px-3 py-3 font-bold">Operador</th>
                            <th class="px-3 py-3 font-bold">Pagamento</th>
                            <th class="px-3 py-3 text-right font-bold">Total</th>
                            <th class="px-3 py-3 font-bold">Status</th>
                            <th class="px-5 py-3 text-right font-bold">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @foreach($sales as $sale)
                            <tr class="hover:bg-muted/40">
                                <td class="px-5 py-3 font-mono font-bold">{{ $sale->formattedCode() }}</td>
                                <td class="px-3 py-3 tabular-nums">{{ \Illuminate\Support\Carbon::parse($sale->sold_at)->timezone(config('pos.timezone'))->format('d/m/Y H:i') }}</td>
                                <td class="px-3 py-3">{{ $sale->operator->name ?? '-' }}</td>
                                <td class="px-3 py-3">{{ $sale->payments->whereNull('sale_installment_id')->map(fn($p) => $p->displayLabel())->implode(' + ') ?: 'Fiado' }}</td>
                                <td class="px-3 py-3 text-right font-extrabold tabular-nums">{{ \App\Domain\Support\Money::format($sale->total_cents) }}</td>
                                <td class="px-3 py-3">
                                    @if($sale->isCancelled())
                                        <span class="rounded-[999px] bg-destructive/10 px-2.5 py-1 text-[11px] font-bold text-destructive">Cancelada</span>
                                    @elseif($sale->isWrittenOff())
                                        <span class="rounded-[999px] bg-destructive/10 px-2.5 py-1 text-[11px] font-bold text-destructive">Perda · {{ \App\Domain\Support\Money::format($sale->written_off_cents) }}</span>
                                    @elseif($sale->isPartial())
                                        <span class="rounded-[999px] bg-warning/15 px-2.5 py-1 text-[11px] font-bold text-warning-text">Parcial · resta {{ \App\Domain\Support\Money::format($sale->balance_cents) }}</span>
                                    @else
                                        <span class="rounded-[999px] bg-success/10 px-2.5 py-1 text-[11px] font-bold text-success-text">Quitada</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <a href="{{ route('receipts.show', $sale) }}" class="font-bold text-primary-text hover:underline">Abrir recibo</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-border px-5 py-3">{{ $sales->links() }}</div>
        @endif
    </section>
</div>
@endsection
