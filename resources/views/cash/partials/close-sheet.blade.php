{{-- Sheet de fechamento: sem diferença confirma direto; com diferença, o botão
     só habilita com o motivo escrito. Após confirmar, o turno trava. --}}
<div x-cloak class="sheet-backdrop z-[60]" :class="sheetOpen ? 'open' : ''" @click="closeSheet()"></div>

<section
    x-cloak
    tabindex="-1"
    data-testid="close-sheet"
    class="sheet p-5 pb-6"
    :class="sheetOpen ? 'open' : ''"
    role="dialog"
    aria-modal="true"
    aria-labelledby="close-sheet-title"
    :aria-hidden="sheetOpen ? 'false' : 'true'"
    @keydown.escape.window="sheetOpen && closeSheet()"
>
    <header class="flex items-center gap-3">
        <h2 id="close-sheet-title" class="mr-auto text-xl font-extrabold tracking-tight" x-text="sheetTitle"></h2>
        <button type="button" @click="closeSheet()" aria-label="Fechar" class="h-12 w-12 rounded-full bg-muted text-[19px] text-muted-foreground hover:bg-secondary hover:text-foreground">×</button>
    </header>

    <div class="mt-3.5">
        <div class="flex items-center justify-between gap-2.5 border-b border-border py-3 text-sm">
            <span>Contado na gaveta</span><strong class="tabular-nums" x-text="fmt(countedCashCents)"></strong>
        </div>
        <div class="flex items-center justify-between gap-2.5 border-b border-border py-3 text-sm">
            <span>Esperado (dinheiro)</span>
            @if($hideExpected)
                <strong>Oculto</strong>
            @else
                <strong class="tabular-nums" x-text="fmt(expectedCashCents)"></strong>
            @endif
        </div>
        <div class="flex items-center justify-between gap-2.5 py-3 text-sm">
            <span>Diferença</span>
            @if($hideExpected)
                <strong class="text-muted-foreground">—</strong>
            @else
                <strong class="tabular-nums" :class="totalDiff === 0 ? 'text-success' : 'text-destructive'" x-text="totalDiff === 0 ? 'R$ 0,00 — sem diferença' : ((totalDiff > 0 ? '+' : '−') + 'R$ ' + (Math.abs(totalDiff) / 100).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }))"></strong>
            @endif
        </div>
    </div>

    <div x-show="sheetMode === 'motivo' || hide" style="display:none" class="mt-3.5">
        <label for="close_motivo" class="block text-[13.5px] font-bold text-muted-foreground" x-text="hide ? 'Motivo (registrado se houver diferença)' : 'Motivo da diferença (obrigatório)'"></label>
        <textarea
            id="close_motivo"
            name="difference_reason"
            x-model="reason"
            rows="3"
            placeholder="Ex.: troco pago errado / nota esquecida na gaveta…"
            class="mt-1.5 min-h-[84px] w-full rounded-[12px] border border-input bg-background p-3 text-sm resize-y focus:border-accent-line focus:shadow-[0_0_0_3px_rgb(138_90_0_/_0.10)] focus:outline-none"
        ></textarea>
    </div>

    <p class="mt-2.5 min-h-[1.4em] text-[13px] font-semibold text-muted-foreground" x-text="sheetHint"></p>

    <button
        type="submit"
        data-testid="close-sheet-confirm"
        @click="confirmClose($event)"
        :disabled="!canConfirm"
        class="mt-3 h-14 w-full rounded-[12px] bg-primary text-base font-extrabold text-primary-foreground transition hover:bg-primary-hover active:translate-y-px disabled:cursor-not-allowed disabled:bg-muted disabled:text-muted-foreground disabled:shadow-[inset_0_0_0_1px_var(--color-border)]"
        x-text="sheetMode === 'motivo' && reason.trim() === '' ? 'Justifique a diferença para fechar' : (sheetMode === 'motivo' ? 'Confirmar fechamento com diferença' : 'Confirmar fechamento')"
    ></button>
</section>
