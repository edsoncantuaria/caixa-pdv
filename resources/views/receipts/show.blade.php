@extends('layouts.app')

@section('title', 'Recibo '.$sale->formattedCode().' · Point Of Sale')

@section('content')
<div class="mx-auto max-w-4xl space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <a href="{{ route('sales.index') }}" class="text-xs font-bold text-primary-text hover:underline">← Voltar para vendas</a>
            <h1 class="mt-1 text-2xl font-bold tracking-tight">Recibo {{ $sale->formattedCode() }}</h1>
            <p class="text-xs text-muted-foreground">
                {{ \Illuminate\Support\Carbon::parse($sale->sold_at)->timezone(config('pos.timezone'))->format('d/m/Y \à\s H:i') }} · Operador: {{ $sale->operator->name ?? '-' }}
                @if($sale->reprint_count > 0) · Reimpresso {{ $sale->reprint_count }}× @endif
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('receipts.thermal', ['sale' => $sale, 'w' => 80]) }}" target="_blank" class="h-10 inline-flex items-center rounded-[8px] bg-primary px-4 text-sm font-semibold text-primary-foreground">Térmico 80mm</a>
            <a href="{{ route('receipts.thermal', ['sale' => $sale, 'w' => 58]) }}" target="_blank" class="h-11 inline-flex items-center rounded-[8px] border border-input bg-card px-3 text-xs font-bold hover:bg-muted">58mm</a>
            <a href="{{ route('receipts.pdf', $sale) }}" target="_blank" class="h-11 inline-flex items-center rounded-[8px] border border-input bg-card px-3 text-sm font-semibold hover:bg-muted">PDF A4</a>
            <a href="{{ $whatsAppUrl }}" target="_blank" rel="noopener" class="h-11 inline-flex items-center rounded-[8px] border border-input bg-card px-3 text-sm font-semibold text-success hover:bg-muted">WhatsApp</a>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-[1fr_320px]">
        {{-- Cupom visual --}}
        <section class="rounded-[12px] border border-border bg-card p-6 shadow-soft">
            <div class="flex items-start justify-between border-b border-border pb-4">
                <div>
                    <div class="text-lg font-bold">{{ $sale->store->name }}</div>
                    @if($sale->store->document)<div class="text-xs text-muted-foreground">{{ $sale->store->document }}</div>@endif
                    <div class="text-xs text-muted-foreground">{{ $sale->store->city }}</div>
                </div>
                <span class="rounded-[999px] px-3 py-1 text-xs font-bold {{ $sale->isCancelled() ? 'bg-destructive/12 text-destructive' : 'bg-success/12 text-success' }}">
                    {{ $sale->isCancelled() ? 'Cancelada' : 'Concluída' }}
                </span>
            </div>

            @if($sale->customer_name)
                <div class="mt-3 text-xs"><strong>Cliente:</strong> {{ $sale->customer_name }}</div>
            @endif

            <table class="mt-4 w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-border text-muted-foreground">
                        <th class="py-2 font-bold">Item</th>
                        <th class="py-2 text-right font-bold">Qtd</th>
                        <th class="py-2 text-right font-bold">Unitário</th>
                        <th class="py-2 text-right font-bold">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @foreach($sale->items as $item)
                        <tr>
                            <td class="py-2.5 font-semibold">{{ $item->product_name }} @if($item->product_variant)<span class="text-muted-foreground">({{ $item->product_variant }})</span>@endif</td>
                            <td class="py-2.5 text-right tabular-nums">{{ $item->qty }}</td>
                            <td class="py-2.5 text-right tabular-nums">{{ \App\Domain\Support\Money::format($item->unit_price_cents) }}</td>
                            <td class="py-2.5 text-right font-bold tabular-nums">{{ \App\Domain\Support\Money::format($item->total_cents) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="mt-4 space-y-1.5 border-t border-border pt-4 text-xs">
                <div class="flex justify-between text-muted-foreground"><span>Subtotal</span><span class="tabular-nums">{{ \App\Domain\Support\Money::format($sale->subtotal_cents) }}</span></div>
                @if($sale->discount_cents > 0)
                    <div class="flex justify-between text-destructive"><span>Desconto</span><span class="tabular-nums">-{{ \App\Domain\Support\Money::format($sale->discount_cents) }}</span></div>
                @endif
                <div class="flex justify-between text-base font-bold"><span>Total</span><span class="tabular-nums">{{ \App\Domain\Support\Money::format($sale->total_cents) }}</span></div>
                <div class="pt-2">
                    @foreach($sale->payments as $p)
                        <div class="flex justify-between text-muted-foreground"><span>{{ $p->methodLabel() }}</span><span class="tabular-nums">{{ \App\Domain\Support\Money::format($p->amount_cents) }}</span></div>
                    @endforeach
                    @if($sale->change_cents > 0)
                        <div class="flex justify-between font-bold text-success"><span>Troco</span><span class="tabular-nums">{{ \App\Domain\Support\Money::format($sale->change_cents) }}</span></div>
                    @endif
                </div>
            </div>

            <div class="mt-5 rounded-[12px] bg-muted px-3.5 py-2.5 text-center text-[11px] font-semibold text-muted-foreground">
                Comprovante interno de venda — não é documento fiscal.
            </div>

            @if($sale->isCancelled())
                <div class="mt-4 rounded-[12px] border border-destructive/30 bg-destructive/10 p-3 text-xs text-destructive">
                    <strong>Cancelada</strong> por {{ $sale->cancelledBy->name ?? '-' }}: {{ $sale->cancel_reason }}
                </div>
            @endif
        </section>

        {{-- Ações laterais: link público, reimpressão e cancelamento --}}
        <div class="space-y-4">
            <section class="rounded-[12px] border border-border bg-card p-6 shadow-soft space-y-3">
                <h2 class="text-sm font-bold">Compartilhar e reimprimir</h2>
                <div>
                    <label for="public_link" class="block text-[11px] font-bold text-muted-foreground">Link público do cliente (sem login)</label>
                    <input id="public_link" readonly value="{{ $publicUrl }}" class="mt-1 h-11 w-full rounded-[8px] border border-input bg-background px-2.5 text-sm">
                </div>
                <form method="POST" action="{{ route('receipts.reprint', $sale) }}">
                    @csrf
                    <button type="submit" class="h-11 w-full rounded-[8px] border border-input bg-background text-sm font-semibold hover:bg-muted">
                        Emitir via de reimpressão
                    </button>
                </form>
            </section>

            @if($canCancel)
            <section class="rounded-[16px] border border-destructive/30 bg-card p-5 shadow-soft">
                <h2 class="text-sm font-bold text-destructive">Cancelar venda</h2>
                <p class="mt-1 text-xs text-muted-foreground">Os itens voltam automaticamente para o estoque e o caixa é atualizado.</p>
                <form method="POST" action="{{ route('receipts.cancel', $sale) }}" class="mt-3 space-y-3" data-confirm="Cancelar esta venda?" data-confirm-text="O estoque volta e o valor sai do caixa. O cancelamento fica registrado na auditoria e não pode ser desfeito." data-confirm-label="Cancelar venda" data-confirm-tone="danger">
                    @csrf
                    <div>
                        <label for="cancel_reason" class="block text-sm font-semibold">Motivo obrigatório</label>
                        <input id="cancel_reason" name="cancel_reason" required placeholder="Ex.: Cliente desistiu / item duplicado" class="mt-1 h-11 w-full rounded-[8px] border border-input bg-background px-3 text-sm">
                    </div>
                    <button type="submit" class="h-10 w-full rounded-[8px] bg-destructive text-sm font-semibold text-primary-foreground">
                        Cancelar venda e estornar estoque
                    </button>
                </form>
            </section>
            @endif
        </div>
    </div>
</div>
@endsection
