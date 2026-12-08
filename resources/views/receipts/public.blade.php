@extends('layouts.guest')

@section('title', 'Recibo '.$sale->formattedCode().' · '.$sale->store->name)

@section('content')
<main class="mx-auto max-w-md px-4 py-8">
    <section class="rounded-[16px] border border-border bg-card p-6 shadow-sm">
        <div class="flex items-center justify-between border-b border-border pb-4">
            <div class="flex items-center gap-3">
                <img src="/brand/mark-light.svg" alt="P.O.S." class="h-9 w-9 dark:hidden">
                <img src="/brand/mark-dark.svg" alt="P.O.S." class="hidden h-9 w-9 dark:block">
                <div>
                    <h1 class="text-base font-bold">{{ $sale->store->name }}</h1>
                    <div class="text-xs text-muted-foreground">{{ $sale->store->city }}</div>
                </div>
            </div>
            <span class="rounded-[32px] bg-primary/12 px-3 py-1 text-xs font-bold text-primary-text">{{ $sale->formattedCode() }}</span>
        </div>

        <div class="mt-4 text-xs text-muted-foreground">
            Emitido em {{ \Illuminate\Support\Carbon::parse($sale->sold_at)->timezone(config('pos.timezone'))->format('d/m/Y \à\s H:i') }}
            @if($sale->customer_name) · Cliente: <strong class="text-foreground">{{ $sale->customer_name }}</strong>@endif
        </div>

        <ul class="mt-4 divide-y divide-border text-xs">
            @foreach($sale->items as $item)
                <li class="flex justify-between py-2.5">
                    <div>
                        <div class="font-bold">{{ $item->qty }}× {{ $item->product_name }}</div>
                        @if($item->product_variant)<div class="text-muted-foreground">{{ $item->product_variant }}</div>@endif
                    </div>
                    <span class="font-bold tabular-nums">{{ \App\Domain\Support\Money::format($item->total_cents) }}</span>
                </li>
            @endforeach
        </ul>

        <div class="mt-4 space-y-1 border-t border-border pt-4 text-xs">
            @if($sale->discount_cents > 0)
                <div class="flex justify-between text-destructive"><span>Desconto</span><span class="tabular-nums">-{{ \App\Domain\Support\Money::format($sale->discount_cents) }}</span></div>
            @endif
            <div class="flex justify-between text-lg font-bold"><span>Total</span><span class="tabular-nums">{{ \App\Domain\Support\Money::format($sale->total_cents) }}</span></div>
            <div class="pt-1 text-muted-foreground">
                Pagamento: {{ $sale->payments->whereNull('sale_installment_id')->map(fn($p) => $p->displayLabel().' '.\App\Domain\Support\Money::format($p->amount_cents))->implode(' + ') ?: 'Sem entrada (fiado)' }}
            </div>
            @php($receivables = $sale->installments->where('kind', \App\Models\SaleInstallment::KIND_RECEIVABLE))
            @if($receivables->isNotEmpty())
                <div class="flex justify-between pt-2 font-semibold"><span>Total pago</span><span class="tabular-nums">{{ \App\Domain\Support\Money::format($sale->netPaidCents()) }}</span></div>
                <div class="flex justify-between font-bold"><span>Resto a pagar</span><span class="tabular-nums">{{ \App\Domain\Support\Money::format($sale->balance_cents) }}</span></div>
                @if($sale->isWrittenOff())
                    <div class="flex justify-between"><span>Baixado como perda</span><span class="tabular-nums">{{ \App\Domain\Support\Money::format($sale->written_off_cents) }}</span></div>
                @endif
                <ul class="mt-2 divide-y divide-border border-t border-border pt-2">
                    @foreach($receivables as $inst)
                        <li class="flex justify-between py-1">
                            <span>Parcela {{ $inst->label() }} · {{ \Illuminate\Support\Carbon::parse($inst->due_date)->format('d/m/Y') }} ({{ $inst->statusLabel() }})</span>
                            <span class="font-bold tabular-nums">{{ \App\Domain\Support\Money::format($inst->amount_cents) }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="mt-5 rounded-[12px] bg-muted px-3 py-2.5 text-center text-[11px] font-semibold text-muted-foreground">
            Comprovante interno de venda — não é documento fiscal.
        </div>
    </section>
</main>
@endsection
