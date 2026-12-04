{{-- Cabeçalho da sacola --}}
<div class="border-b border-border px-5 py-4">
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-2">
            <svg class="h-5 w-5 text-primary-text" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
            <h2 class="text-base font-extrabold tracking-tight">Sacola · <span x-text="itemCount"></span> <span x-text="itemCount === 1 ? 'item' : 'itens'"></span></h2>
        </div>
        <button type="button" x-show="cart.length > 0" @click="clearCart()" class="text-xs font-bold text-destructive hover:underline">Limpar</button>
    </div>

    {{-- Divulgação progressiva: + Desconto e + Cliente só abrem quando clicados --}}
    <div class="mt-3 grid grid-cols-2 gap-2">
        <button type="button" @click="showDiscount = !showDiscount; if (showDiscount) $nextTick(() => $refs.discountField?.focus())" :class="discountCents > 0 ? 'border-primary bg-primary/12 text-primary-text' : 'border-border bg-background text-foreground hover:bg-muted'" class="h-9 rounded-[10px] border text-xs font-bold">
            % + Desconto
        </button>
        <button type="button" @click="showCustomer = !showCustomer" :class="customerName ? 'border-primary bg-primary/12 text-primary-text' : 'border-border bg-background text-foreground hover:bg-muted'" class="h-9 rounded-[10px] border text-xs font-bold">
            + Cliente
        </button>
    </div>

    <div x-show="showDiscount" class="mt-2.5 flex gap-1.5" style="display:none">
        <input x-ref="discountField" x-model="discountInput" aria-label="Valor do desconto" placeholder="Desconto (ex.: 5,00)" class="h-9 flex-1 rounded-[8px] border border-input bg-background px-3 text-xs font-bold">
        <button type="button" @click="discountMode = discountMode === 'brl' ? 'pct' : 'brl'" class="h-9 rounded-[8px] border border-input bg-muted px-3 text-xs font-extrabold" x-text="discountMode === 'brl' ? 'R$' : '%'"></button>
    </div>

    <div x-show="showCustomer" class="mt-2.5" style="display:none">
        <input x-model="customerName" aria-label="Nome do cliente no recibo" placeholder="Nome do cliente no recibo" class="h-9 w-full rounded-[8px] border border-input bg-background px-3 text-xs">
    </div>
</div>

{{-- Lista de itens da sacola --}}
<div class="flex-1 overflow-y-auto px-5 py-4">
    <div x-show="errorMsg && !tenderOpen" class="mb-3 rounded-[12px] border border-destructive/30 bg-destructive/10 px-3 py-2 text-xs font-semibold text-destructive" role="alert" x-text="errorMsg" style="display:none"></div>

    <div x-show="cart.length === 0" class="flex h-full flex-col items-center justify-center py-10 text-center">
        <div class="flex h-12 w-12 items-center justify-center rounded-[16px] bg-primary/10 text-primary-text">
            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
        </div>
        <div class="mt-3 text-sm font-extrabold">Sacola vazia</div>
        <p class="mt-1 max-w-[220px] text-xs text-muted-foreground">Toque nos produtos ao lado ou bipe o código de barras para começar.</p>
    </div>

    <div class="space-y-2.5" x-show="cart.length > 0">
        <template x-for="(item, idx) in cart" :key="item.product_id">
            <div class="rounded-[14px] border border-border bg-background p-3">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="truncate text-xs font-extrabold text-foreground" x-text="item.name"></div>
                        <div class="text-[11px] text-muted-foreground" x-text="window.formatBrl(item.price_cents) + ' cada'"></div>
                    </div>
                    <button type="button" @click="removeCartItem(idx)" aria-label="Remover item" class="rounded-[6px] p-1 text-muted-foreground hover:bg-destructive/10 hover:text-destructive">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/></svg>
                    </button>
                </div>
                <div class="mt-2.5 flex items-center justify-between">
                    <div class="flex items-center gap-1.5">
                        <button type="button" @click="decQty(idx)" aria-label="Diminuir quantidade" class="flex h-8 w-8 items-center justify-center rounded-[8px] border border-input bg-card text-sm font-extrabold hover:bg-muted">−</button>
                        <span class="w-7 text-center text-xs font-extrabold tabular-nums" x-text="item.qty"></span>
                        <button type="button" @click="incQty(idx)" aria-label="Aumentar quantidade" class="flex h-8 w-8 items-center justify-center rounded-[8px] border border-input bg-card text-sm font-extrabold hover:bg-muted">+</button>
                    </div>
                    <div class="text-sm font-extrabold tabular-nums" x-text="window.formatBrl(item.price_cents * item.qty)"></div>
                </div>
            </div>
        </template>
    </div>
</div>

{{-- Rodapé tingido com Total gigante + único botão principal Cobrar --}}
<div class="border-t border-border bg-accent/50 p-5 space-y-3">
    <div class="space-y-1 text-xs">
        <div class="flex justify-between text-muted-foreground">
            <span>Subtotal</span>
            <span class="tabular-nums" x-text="window.formatBrl(subtotalCents)"></span>
        </div>
        <div class="flex justify-between text-destructive" x-show="discountCents > 0" style="display:none">
            <span>Desconto</span>
            <span class="tabular-nums" x-text="'-' + window.formatBrl(discountCents)"></span>
        </div>
        <div class="flex items-baseline justify-between pt-1">
            <span class="text-sm font-bold">Total</span>
            <span class="text-3xl font-extrabold tracking-tight text-primary-text tabular-nums" x-text="window.formatBrl(totalCents)"></span>
        </div>
    </div>

    <button
        type="button"
        @click="openTender()"
        :disabled="cart.length === 0 || !registerOpen"
        class="flex h-13 w-full items-center justify-center gap-2 rounded-[14px] bg-primary text-sm font-extrabold text-primary-foreground shadow-sm transition hover:opacity-95 disabled:opacity-50"
    >
        <span x-text="'Cobrar ' + window.formatBrl(totalCents)"></span>
        <kbd class="rounded-[6px] bg-foreground/25 px-1.5 py-0.5 text-[11px]">F4</kbd>
    </button>
</div>
