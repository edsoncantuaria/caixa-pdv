{{-- Acordeão: conferência esperado x contado por forma de pagamento.
     Estes inputs contam para o herói e vão no POST do fechamento. --}}
<div class="px-[22px] pb-4 pt-2">
    <p class="pb-2 text-[12.5px] text-muted-foreground">Digite o valor contado por forma. A diferença aparece na hora. Depois de fechar, o turno fica travado no histórico.</p>
    @foreach($paymentMethods as $key => $label)
        <div class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-2.5 border-b border-border py-2.5 last:border-b-0 sm:grid-cols-[minmax(0,1fr)_auto_auto_auto]">
            <span class="text-sm font-bold">{{ $label }}</span>
            <span class="hidden text-right text-sm tabular-nums text-muted-foreground sm:block">
                @if($hideExpected) — @else <span x-text="fmt(exp['{{ $key }}'])"></span> @endif
            </span>
            <input
                name="counted[{{ $key }}]"
                x-model="counted['{{ $key }}']"
                @if($key === 'cash') @input="syncBillsFromCounted()" @endif
                inputmode="decimal"
                aria-label="Valor contado em {{ $label }}"
                class="h-11 w-32 rounded-[10px] border border-input bg-background px-3 text-right font-mono text-sm font-bold tabular-nums"
            >
            <span class="min-w-[76px] text-right text-sm font-bold tabular-nums" :class="hide ? '' : diffClass(diff('{{ $key }}'))" x-text="hide ? '—' : fmt(diff('{{ $key }}'))"></span>
        </div>
    @endforeach
</div>
