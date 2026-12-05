@php
    use App\Domain\Support\Money;
    $tz = config('pos.timezone');
@endphp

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
