@extends('layouts.app')

@section('title', 'Vendas e recibos · Point Of Sale')

@section('content')
<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">Vendas e recibos</h1>
            <p class="text-xs text-muted-foreground">Consulte vendas, imprima segunda via térmica/PDF ou compartilhe por link.</p>
        </div>
        <a href="{{ route('pos.index') }}" class="inline-flex h-10 items-center rounded-[8px] bg-primary px-5 text-sm font-semibold text-primary-foreground">Nova venda</a>
    </div>

    <form method="GET" class="flex flex-wrap gap-2">
        <input name="q" value="{{ $search }}" placeholder="Buscar nº do recibo ou cliente..." class="h-11 w-64 rounded-[8px] border border-input bg-card px-3 text-sm">
        <select name="status" class="h-11 rounded-[8px] border border-input bg-card px-3 text-sm font-semibold">
            <option value="">Todos os status</option>
            <option value="completed" @selected($status === 'completed')>Concluídas</option>
            <option value="cancelled" @selected($status === 'cancelled')>Canceladas</option>
        </select>
        <button type="submit" class="h-11 rounded-[8px] border border-input bg-card px-4 text-sm font-semibold hover:bg-muted">Filtrar</button>
    </form>

    <section class="rounded-[12px] border border-border bg-card p-6 shadow-soft">
        @if($sales->isEmpty())
            <div class="py-8 text-center">
                <div class="text-base font-bold">Nenhuma venda registrada</div>
                <p class="mt-1 text-sm text-muted-foreground">Abra o caixa e faça sua primeira venda para emitir recibos.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-border text-muted-foreground">
                            <th class="py-2 pr-3 font-bold">Recibo</th>
                            <th class="py-2 pr-3 font-bold">Data / Hora</th>
                            <th class="py-2 pr-3 font-bold">Operador</th>
                            <th class="py-2 pr-3 font-bold">Pagamento</th>
                            <th class="py-2 pr-3 text-right font-bold">Total</th>
                            <th class="py-2 pr-3 font-bold">Status</th>
                            <th class="py-2 text-right font-bold">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @foreach($sales as $sale)
                            <tr>
                                <td class="py-3 pr-3 font-bold">{{ $sale->formattedCode() }}</td>
                                <td class="py-3 pr-3">{{ \Illuminate\Support\Carbon::parse($sale->sold_at)->timezone(config('pos.timezone'))->format('d/m/Y H:i') }}</td>
                                <td class="py-3 pr-3">{{ $sale->operator->name ?? '-' }}</td>
                                <td class="py-3 pr-3">{{ $sale->payments->map(fn($p) => $p->methodLabel())->implode(' + ') }}</td>
                                <td class="py-3 pr-3 text-right font-bold tabular-nums">{{ \App\Domain\Support\Money::format($sale->total_cents) }}</td>
                                <td class="py-3 pr-3">
                                    @if($sale->isCancelled())
                                        <span class="rounded-[999px] bg-destructive/12 px-2.5 py-0.5 text-[11px] font-bold text-destructive">Cancelada</span>
                                    @else
                                        <span class="rounded-[999px] bg-success/12 px-2.5 py-0.5 text-[11px] font-bold text-success">Concluída</span>
                                    @endif
                                </td>
                                <td class="py-3 text-right">
                                    <a href="{{ route('receipts.show', $sale) }}" class="font-bold text-primary-text hover:underline">Abrir recibo</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $sales->links() }}</div>
        @endif
    </section>
</div>
@endsection
