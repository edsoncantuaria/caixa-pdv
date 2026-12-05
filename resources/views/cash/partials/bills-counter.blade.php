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
