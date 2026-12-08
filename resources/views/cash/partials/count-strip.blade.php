{{-- Contar É o trabalho desta tela: faixa INLINE logo abaixo do herói.
     Abre preenchida com o esperado do dia; − / + ajustam na hora e o total
     é ao vivo. Moedas entram como valor total (input). --}}
<section class="overflow-hidden rounded-[16px] border border-border bg-card shadow-soft" aria-label="Contagem da gaveta">
    <header class="flex items-baseline justify-between gap-2.5 border-b border-border px-[22px] pb-3 pt-4">
        <h2 class="text-[15px] font-extrabold uppercase tracking-[0.02em] text-muted-foreground">Contagem da gaveta</h2>
        <span class="font-mono text-[15px] font-bold" aria-live="polite">Contado <span class="tabular-nums" x-text="fmt(billsTotal)"></span></span>
    </header>
    <div class="grid grid-cols-1 gap-0 px-3 pb-3.5 pt-1.5 sm:grid-cols-2 lg:grid-cols-3">
        <template x-for="d in [200, 100, 50, 20, 10, 5, 2]" :key="d">
            <div class="flex items-center gap-2 rounded-[10px] px-2.5 py-2">
                <span class="min-w-[62px] font-mono text-sm font-bold" x-text="'R$ ' + d"></span>
                <span class="flex items-center gap-1">
                    <button type="button" @click="bills[d] = Math.max(0, bills[d] - 1); applyBills()" class="h-12 w-12 rounded-[10px] border border-border bg-card text-lg font-bold hover:border-accent-line hover:bg-accent" :aria-label="'Menos uma nota de ' + d">−</button>
                    <output class="min-w-[26px] text-center font-mono font-extrabold" x-text="bills[d]"></output>
                    <button type="button" @click="bills[d] = bills[d] + 1; applyBills()" class="h-12 w-12 rounded-[10px] border border-border bg-card text-lg font-bold hover:border-accent-line hover:bg-accent" :aria-label="'Mais uma nota de ' + d">+</button>
                </span>
                <span class="ml-auto text-right text-[13.5px] font-bold tabular-nums" x-text="fmt(d * 100 * bills[d])"></span>
            </div>
        </template>
        <div class="flex items-center gap-2 rounded-[10px] px-2.5 py-2">
            <label for="count_coins" class="min-w-[62px] font-mono text-sm font-bold">Moedas</label>
            <input id="count_coins" x-model="coins" @input="applyBills()" inputmode="decimal" placeholder="0,00" aria-label="Valor total em moedas" class="h-12 w-24 rounded-[10px] border border-input bg-background px-2 text-right font-mono text-sm font-bold tabular-nums">
            <span class="ml-auto text-right text-[13.5px] font-bold tabular-nums" x-text="fmt(parse(coins))"></span>
        </div>
    </div>
</section>
