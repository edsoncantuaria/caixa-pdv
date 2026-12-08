{{-- Praça do total: número vivo com filete mel, sacola INLINE (colapsa quando
     vazia), card de venda registrada e o botão Cobrar com o valor dentro --}}
<div class="flex flex-col gap-4">
    <div class="rounded-[16px] border border-border bg-card p-[22px] pb-5 shadow-soft">
        <div class="flex items-baseline justify-between gap-2.5">
            <span class="total-label">Total a pagar</span>
            <span class="font-mono text-xs text-muted-foreground" x-text="itemCount > 0 ? itemCount + (itemCount === 1 ? ' item' : ' itens') : ''"></span>
        </div>
        <div class="total-wrap mt-2">
            <div class="value text-[clamp(52px,4.4vw,68px)]" data-testid="cart-total" x-effect="window.setLiveTotal($el, totalCents)"><small>R$</small>0,00</div>
            <i class="fillet" aria-hidden="true"></i>
        </div>
    </div>

    {{-- Sacola inline: visível sem abrir nada; colapsa quando vazia --}}
    <section class="rounded-[16px] border border-border bg-card px-[22px] pb-4 shadow-soft" aria-label="Sacola da venda" data-testid="pos-bag">
        <header class="flex items-center gap-2.5 border-b border-border py-3.5">
            <h2 class="text-[15px] font-extrabold tracking-tight">Sacola</h2>
            <span class="rounded-[6px] bg-muted px-2 py-0.5 font-mono text-[11.5px] font-bold text-muted-foreground" x-text="cart.length === 0 ? 'vazia' : itemCount + (itemCount === 1 ? ' item' : ' itens')"></span>
            <button type="button" x-show="cart.length > 0" @click="askClear()" class="ml-auto text-[13px] font-bold text-muted-foreground hover:text-destructive" style="display:none">Limpar</button>
        </header>

        <div x-show="errorMsg && !tenderOpen" class="mt-3 rounded-[10px] border border-destructive/30 bg-destructive/10 px-3 py-2 text-xs font-semibold text-destructive" role="alert" x-text="errorMsg" style="display:none"></div>

        <p class="py-3.5 text-sm text-muted-foreground" x-show="cart.length === 0">Sacola vazia — toque num favorito para começar.</p>

        <ul class="pt-1" x-show="cart.length > 0" style="display:none">
            <template x-for="(item, idx) in cart" :key="item.product_id">
                <li class="bag-item border-b border-border py-3 last:border-b-0">
                    <div class="flex items-baseline justify-between gap-2.5">
                        <span class="truncate text-sm font-bold tracking-tight" x-text="item.name"></span>
                        <span class="whitespace-nowrap text-[15px] font-extrabold tabular-nums" x-text="window.formatBrl(item.price_cents * item.qty)"></span>
                    </div>
                    <div class="mt-0.5 font-mono text-xs text-muted-foreground" x-text="window.formatBrl(item.price_cents) + ' un'"></div>
                    <div class="mt-2 flex items-center justify-between gap-2.5">
                        <span class="inline-flex items-center overflow-hidden rounded-[10px] bg-muted">
                            <button type="button" @click="decQty(idx)" class="h-12 w-12 text-xl font-bold hover:bg-secondary" x-bind:aria-label="'Diminuir ' + item.name">−</button>
                            <output class="min-w-[34px] text-center text-[15px] font-extrabold tabular-nums" x-bind:aria-label="'Quantidade de ' + item.name" x-text="item.qty"></output>
                            <button type="button" @click="incQty(idx)" class="h-12 w-12 text-xl font-bold hover:bg-secondary" x-bind:aria-label="'Aumentar ' + item.name">+</button>
                        </span>
                        <button type="button" @click="removeCartItem(idx)" class="min-h-12 text-[13px] font-bold text-muted-foreground hover:text-destructive">Remover</button>
                    </div>
                </li>
            </template>
        </ul>

        <div class="flex flex-wrap gap-2 pt-3" x-show="cart.length > 0" style="display:none">
            <button type="button" @click="setQuickDiscount(5)" :aria-pressed="discountMode === 'pct' && discountInput === '5' ? 'true' : 'false'" :class="discountMode === 'pct' && discountInput === '5' ? 'bg-accent text-primary-text shadow-[inset_0_0_0_1.5px_var(--color-accent-line)]' : 'bg-muted hover:bg-secondary'" class="h-11 rounded-[10px] px-3.5 text-[13px] font-bold">Desconto 5%</button>
            <button type="button" @click="setQuickDiscount(10)" :aria-pressed="discountMode === 'pct' && discountInput === '10' ? 'true' : 'false'" :class="discountMode === 'pct' && discountInput === '10' ? 'bg-accent text-primary-text shadow-[inset_0_0_0_1.5px_var(--color-accent-line)]' : 'bg-muted hover:bg-secondary'" class="h-11 rounded-[10px] px-3.5 text-[13px] font-bold">Desconto 10%</button>
            <button type="button" @click="showDiscount = !showDiscount; if (showDiscount) $nextTick(() => $refs.discountField?.focus())" :class="discountInput !== '' && discountMode === 'brl' ? 'bg-accent text-primary-text' : 'bg-muted hover:bg-secondary'" class="h-11 rounded-[10px] px-3.5 text-[13px] font-bold">Outro valor</button>
            <button type="button" @click="showCustomer = !showCustomer" :class="customerName ? 'bg-accent text-primary-text' : 'bg-muted hover:bg-secondary'" class="h-11 rounded-[10px] px-3.5 text-[13px] font-bold">Cliente</button>
        </div>

        <div x-show="showDiscount" class="mt-2.5 flex gap-1.5" style="display:none">
            <input x-ref="discountField" x-model="discountInput" @keydown.enter.prevent="showDiscount = false" aria-label="Valor do desconto" placeholder="Desconto (ex.: 5,00)" class="h-11 flex-1 rounded-[10px] border border-input bg-background px-3 text-sm font-bold tabular-nums">
            <button type="button" @click="discountMode = discountMode === 'brl' ? 'pct' : 'brl'" class="h-11 w-12 rounded-[10px] border border-input bg-muted text-sm font-extrabold" x-text="discountMode === 'brl' ? 'R$' : '%'"></button>
        </div>

        <div x-show="showCustomer" class="mt-2.5" style="display:none">
            <input x-model="customerName" aria-label="Nome do cliente no recibo" placeholder="Nome do cliente no recibo" class="h-11 w-full rounded-[10px] border border-input bg-background px-3 text-sm">
        </div>

        <div class="pt-3" x-show="cart.length > 0 && (subtotalCents !== totalCents)" style="display:none">
            <div class="flex justify-between text-sm text-muted-foreground">
                <span>Subtotal</span>
                <span class="font-bold tabular-nums" x-text="window.formatBrl(subtotalCents)"></span>
            </div>
            <div class="flex justify-between text-sm font-bold text-success" x-show="discountCents > 0" style="display:none">
                <span>Desconto</span>
                <span class="tabular-nums" x-text="'− ' + window.formatBrl(discountCents)"></span>
            </div>
        </div>
    </section>

    {{-- Venda registrada: recibo + troco aparecem aqui depois de confirmar --}}
    <div x-show="lastSale" x-transition class="rounded-[16px] border border-success bg-success/10 p-5" style="display:none" role="status" data-testid="sale-done">
        <strong class="block text-[15.5px] font-extrabold text-success-text">
            Venda registrada · Recibo <span x-text="lastSale?.code"></span>
        </strong>
        <span class="mt-1 block text-sm font-semibold text-muted-foreground">
            <template x-if="lastSale && lastSale.change_cents > 0">
                <span x-text="'Troco de ' + window.formatBrl(lastSale.change_cents) + ' para devolver · sacola limpa para a próxima venda'"></span>
            </template>
            <template x-if="lastSale && lastSale.change_cents === 0">
                <span>Sem troco · sacola limpa para a próxima venda</span>
            </template>
        </span>
        <div class="mt-3.5 flex flex-wrap gap-2">
            <a :href="lastSale?.receipt_url" class="inline-flex h-11 items-center rounded-[10px] border border-border bg-card px-3.5 text-[13.5px] font-bold hover:bg-muted">Ver recibo</a>
            <a :href="lastSale?.thermal_url" target="_blank" class="inline-flex h-11 items-center rounded-[10px] border border-border bg-card px-3.5 text-[13.5px] font-bold hover:bg-muted">Imprimir 80 mm</a>
            <a :href="lastSale?.pdf_url" target="_blank" class="inline-flex h-11 items-center rounded-[10px] border border-border bg-card px-3.5 text-[13.5px] font-bold hover:bg-muted">PDF</a>
        </div>
    </div>

    <button
        type="button"
        @click="openTender()"
        :disabled="cart.length === 0 || !registerOpen"
        data-testid="open-pay"
        class="hidden h-16 w-full items-center justify-center gap-2 rounded-[12px] bg-primary text-lg font-bold tracking-tight text-primary-foreground transition hover:bg-primary-hover active:translate-y-px disabled:cursor-not-allowed disabled:bg-muted disabled:text-muted-foreground disabled:shadow-[inset_0_0_0_1px_var(--color-border)] xl:flex"
    >
        <span>Cobrar</span><span aria-hidden="true">·</span><span class="font-extrabold tabular-nums" x-text="window.formatBrl(totalCents)"></span>
        <kbd class="rounded-[6px] bg-black/20 px-1.5 py-0.5 font-mono text-[11px] font-bold">F4</kbd>
    </button>
</div>
