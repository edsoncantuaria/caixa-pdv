{{-- Comanda: cabeçalho --}}
<div class="border-b border-dashed border-input px-5 py-4">
    <div class="flex items-center justify-between">
        <h2 class="text-base font-bold tracking-tight">Sacola · <span class="tabular-nums" x-text="itemCount"></span> <span x-text="itemCount === 1 ? 'item' : 'itens'"></span></h2>
        <button type="button" x-show="cart.length > 0" @click="clearCart()" class="text-xs font-semibold text-destructive hover:underline">Limpar</button>
    </div>

    <div class="mt-3 grid grid-cols-2 gap-2">
        <button type="button" @click="showDiscount = !showDiscount; if (showDiscount) $nextTick(() => $refs.discountField?.focus())" :class="discountCents > 0 ? 'border-primary bg-accent text-primary-text' : 'border-border bg-background text-foreground hover:bg-muted'" class="flex h-10 items-center justify-center gap-2 rounded-[8px] border text-xs font-semibold">
            <span>Desconto</span><kbd class="rounded-[4px] bg-foreground px-1.5 py-0.5 font-mono text-[10px] font-medium text-background">F6</kbd>
        </button>
        <button type="button" @click="showCustomer = !showCustomer" :class="customerName ? 'border-primary bg-accent text-primary-text' : 'border-border bg-background text-foreground hover:bg-muted'" class="flex h-10 items-center justify-center gap-2 rounded-[8px] border text-xs font-semibold">
            <span>Cliente</span>
        </button>
    </div>

    <div x-show="showDiscount" class="mt-2.5 flex gap-1.5" style="display:none">
        <input x-ref="discountField" x-model="discountInput" aria-label="Valor do desconto" placeholder="Desconto (ex.: 5,00)" class="h-10 flex-1 rounded-[8px] border border-input bg-background px-3 text-sm font-semibold tabular-nums">
        <button type="button" @click="discountMode = discountMode === 'brl' ? 'pct' : 'brl'" class="h-10 w-12 rounded-[8px] border border-input bg-muted text-sm font-bold" x-text="discountMode === 'brl' ? 'R$' : '%'"></button>
    </div>

    <div x-show="showCustomer" class="mt-2.5" style="display:none">
        <input x-model="customerName" aria-label="Nome do cliente no recibo" placeholder="Nome do cliente no recibo" class="h-10 w-full rounded-[8px] border border-input bg-background px-3 text-sm">
    </div>
</div>

{{-- Itens --}}
<div class="flex-1 overflow-y-auto px-5 py-2">
    <div x-show="errorMsg && !tenderOpen" class="my-3 rounded-[8px] border border-destructive/30 bg-destructive/10 px-3 py-2 text-xs font-semibold text-destructive" role="alert" x-text="errorMsg" style="display:none"></div>

    <div x-show="cart.length === 0" class="flex h-full flex-col items-center justify-center py-10 text-center">
        <div class="font-mono text-xs text-muted-foreground">- - - - - - - - - - - - - -</div>
        <div class="mt-3 text-sm font-semibold">Sacola vazia</div>
        <p class="mt-1 max-w-[230px] text-xs text-muted-foreground">Toque num produto ou bipe o código de barras. O total aparece aqui.</p>
        <div class="mt-3 font-mono text-xs text-muted-foreground">- - - - - - - - - - - - - -</div>
    </div>

    <ul x-show="cart.length > 0" class="divide-y divide-dashed divide-input">
        <template x-for="(item, idx) in cart" :key="item.product_id">
            <li class="py-3">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="truncate text-sm font-semibold text-foreground" x-text="item.name"></div>
                        <div class="text-xs text-muted-foreground tabular-nums" x-text="window.formatBrl(item.price_cents) + ' un'"></div>
                    </div>
                    <div class="text-base font-bold tabular-nums" x-text="window.formatBrl(item.price_cents * item.qty)"></div>
                </div>
                <div class="mt-2 flex items-center justify-between">
                    <div class="flex items-center gap-1 rounded-[8px] border border-input bg-background p-0.5">
                        <button type="button" @click="decQty(idx)" aria-label="Diminuir quantidade" class="flex h-9 w-9 items-center justify-center rounded-[6px] text-base font-bold hover:bg-muted">−</button>
                        <span class="w-8 text-center text-sm font-bold tabular-nums" x-text="item.qty"></span>
                        <button type="button" @click="incQty(idx)" aria-label="Aumentar quantidade" class="flex h-9 w-9 items-center justify-center rounded-[6px] text-base font-bold hover:bg-muted">+</button>
                    </div>
                    <button type="button" @click="removeCartItem(idx)" aria-label="Remover item" class="rounded-[6px] px-2 py-1.5 text-xs font-semibold text-muted-foreground hover:bg-destructive/10 hover:text-destructive">Remover</button>
                </div>
            </li>
        </template>
    </ul>
</div>

{{-- Total + cobrar --}}
<div class="border-t border-dashed border-input px-5 pt-4 pb-5">
    <div class="space-y-1 text-sm">
        <div class="flex justify-between text-muted-foreground">
            <span>Subtotal</span>
            <span class="tabular-nums" x-text="window.formatBrl(subtotalCents)"></span>
        </div>
        <div class="flex justify-between text-destructive" x-show="discountCents > 0" style="display:none">
            <span>Desconto</span>
            <span class="tabular-nums" x-text="'-' + window.formatBrl(discountCents)"></span>
        </div>
        <div class="flex items-baseline justify-between pt-2">
            <span class="text-sm font-semibold">Total</span>
            <span data-testid="cart-total" class="text-4xl font-bold tracking-tight tabular-nums" x-text="window.formatBrl(totalCents)"></span>
        </div>
    </div>

    <button
        type="button"
        @click="openTender()"
        :disabled="cart.length === 0 || !registerOpen"
        class="group mt-4 flex h-14 w-full items-center justify-center gap-3 rounded-[12px] bg-primary text-base font-semibold text-primary-foreground transition-[filter] hover:brightness-95 disabled:cursor-not-allowed disabled:bg-muted disabled:text-muted-foreground"
    >
        <span x-text="'Cobrar ' + window.formatBrl(totalCents)"></span>
        <kbd class="rounded-[4px] bg-black/20 group-disabled:bg-transparent group-disabled:ring-1 group-disabled:ring-border px-1.5 py-0.5 font-mono text-[11px] font-medium">F4</kbd>
    </button>
</div>
