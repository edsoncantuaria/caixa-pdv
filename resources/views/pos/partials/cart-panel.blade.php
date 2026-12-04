<div class="space-y-4">
    <div class="flex items-center justify-between border-b border-border pb-3">
        <h2 class="text-lg font-extrabold tracking-tight">Sacola · <span x-text="itemCount"></span></h2>
        <button type="button" x-show="cart.length > 0" @click="clearCart()" class="text-xs font-bold text-destructive hover:underline">Limpar</button>
    </div>

    <div x-show="errorMsg" class="rounded-[12px] border border-destructive/30 bg-destructive/10 px-3 py-2 text-xs font-semibold text-destructive" role="alert" x-text="errorMsg" style="display:none"></div>

    <div x-show="cart.length === 0" class="rounded-[16px] bg-background p-6 text-center text-xs text-muted-foreground">
        Toque nos produtos ou bipe o código de barras para montar a venda.
    </div>

    <div class="max-h-64 space-y-2 overflow-y-auto pr-1" x-show="cart.length > 0">
        <template x-for="(item, idx) in cart" :key="item.product_id">
            <div class="flex items-center justify-between gap-2 rounded-[12px] border border-border bg-background px-3 py-2.5">
                <div class="min-w-0 flex-1">
                    <div class="truncate text-xs font-bold" x-text="item.name"></div>
                    <div class="text-[11px] text-muted-foreground" x-text="window.formatBrl(item.price_cents) + ' cada'"></div>
                </div>
                <div class="flex items-center gap-1.5">
                    <button type="button" @click="decQty(idx)" aria-label="Diminuir quantidade" class="flex h-7 w-7 items-center justify-center rounded-[6px] border border-input bg-card text-xs font-extrabold">−</button>
                    <span class="w-6 text-center text-xs font-extrabold tabular-nums" x-text="item.qty"></span>
                    <button type="button" @click="incQty(idx)" aria-label="Aumentar quantidade" class="flex h-7 w-7 items-center justify-center rounded-[6px] border border-input bg-card text-xs font-extrabold">+</button>
                </div>
                <div class="w-18 text-right text-xs font-extrabold tabular-nums" x-text="window.formatBrl(item.price_cents * item.qty)"></div>
            </div>
        </template>
    </div>
</div>

<div class="mt-4 space-y-3 border-t border-border pt-4">
    <div class="grid grid-cols-2 gap-2">
        <div>
            <label for="pos_discount" class="block text-[11px] font-bold text-muted-foreground">Desconto (F6)</label>
            <div class="mt-1 flex">
                <input id="pos_discount" x-ref="discountField" x-model="discountInput" placeholder="0,00" class="h-9 w-full rounded-l-[6px] border border-input bg-background px-2.5 text-xs font-bold">
                <button type="button" @click="discountMode = discountMode === 'brl' ? 'pct' : 'brl'" class="h-9 rounded-r-[6px] border border-l-0 border-input bg-muted px-2.5 text-xs font-extrabold" x-text="discountMode === 'brl' ? 'R$' : '%'"></button>
            </div>
        </div>
        <div>
            <label for="pos_customer" class="block text-[11px] font-bold text-muted-foreground">Cliente (opcional)</label>
            <input id="pos_customer" x-model="customerName" placeholder="Nome no recibo" class="mt-1 h-9 w-full rounded-[6px] border border-input bg-background px-2.5 text-xs">
        </div>
    </div>

    <div class="space-y-1 text-xs">
        <div class="flex justify-between text-muted-foreground">
            <span>Subtotal</span>
            <span class="tabular-nums" x-text="window.formatBrl(subtotalCents)"></span>
        </div>
        <div class="flex justify-between text-muted-foreground" x-show="discountCents > 0" style="display:none">
            <span>Desconto</span>
            <span class="tabular-nums text-destructive" x-text="'-' + window.formatBrl(discountCents)"></span>
        </div>
        <div class="flex items-baseline justify-between pt-1">
            <span class="text-sm font-bold">Total</span>
            <span class="text-2xl font-extrabold tracking-tight tabular-nums" x-text="window.formatBrl(totalCents)"></span>
        </div>
    </div>

    {{-- Formas de pagamento (misto) --}}
    <div class="grid grid-cols-3 gap-1.5">
        @foreach(['pix' => 'Pix', 'cash' => 'Dinheiro', 'debit' => 'Débito', 'credit' => 'Crédito', 'voucher' => 'Vale', 'other' => 'Outro'] as $key => $label)
            <button type="button" @click="activeMethod = '{{ $key }}'" :class="activeMethod === '{{ $key }}' ? 'border-primary bg-primary/12 text-primary-text' : 'border-border bg-background text-foreground'" class="h-9 rounded-[8px] border text-xs font-bold transition">
                {{ $label }}
            </button>
        @endforeach
    </div>

    <div class="flex gap-2" x-show="totalCents > 0">
        <input x-model="paymentInput" @keydown.enter.prevent="addPayment()" placeholder="Valor parcial ou recebido" class="h-10 flex-1 rounded-[6px] border border-input bg-background px-3 text-xs font-bold">
        <button type="button" @click="addPayment()" class="h-10 rounded-[6px] border border-input bg-muted px-3 text-xs font-bold hover:bg-accent">+ Somar</button>
        <button type="button" x-show="activeMethod === 'pix'" @click="openPixQr()" class="h-10 rounded-[6px] border border-primary bg-primary/12 px-3 text-xs font-bold text-primary-text">QR Pix</button>
    </div>

    {{-- Cédulas rápidas para dinheiro --}}
    <div class="flex flex-wrap gap-1.5" x-show="activeMethod === 'cash' && quickBills.length > 0" style="display:none">
        <template x-for="bill in quickBills" :key="bill">
            <button type="button" @click="addPayment(bill)" class="rounded-[32px] border border-border bg-background px-2.5 py-1 text-[11px] font-bold hover:border-primary" x-text="window.formatBrl(bill)"></button>
        </template>
    </div>

    {{-- Lista de pagamentos adicionados --}}
    <div class="space-y-1.5" x-show="payments.length > 0" style="display:none">
        <template x-for="(p, idx) in payments" :key="idx">
            <div class="flex items-center justify-between rounded-[8px] bg-background px-3 py-1.5 text-xs">
                <span class="font-bold" x-text="methodLabel(p.method)"></span>
                <div class="flex items-center gap-2">
                    <span class="font-extrabold tabular-nums" x-text="window.formatBrl(p.amount_cents)"></span>
                    <button type="button" @click="removePayment(idx)" class="text-destructive font-bold">×</button>
                </div>
            </div>
        </template>
        <div class="flex justify-between rounded-[8px] bg-muted px-3 py-1.5 text-xs font-bold">
            <span x-text="changeCents > 0 ? 'Troco' : 'Falta pagar'"></span>
            <span class="tabular-nums" :class="changeCents > 0 ? 'text-success' : 'text-warning'" x-text="window.formatBrl(changeCents > 0 ? changeCents : remainingCents)"></span>
        </div>
    </div>

    <button
        type="button"
        @click="finalizeSale()"
        :disabled="cart.length === 0 || submitting || !registerOpen"
        class="flex h-12 w-full items-center justify-center gap-2 rounded-[12px] bg-primary text-sm font-extrabold text-primary-foreground shadow-sm transition hover:opacity-95 disabled:opacity-50"
    >
        <span x-text="submitting ? 'Finalizando...' : 'Finalizar venda · ' + window.formatBrl(totalCents)"></span>
        <kbd class="rounded-[6px] bg-primary-foreground/20 px-1.5 py-0.5 text-[11px]">F4</kbd>
    </button>
</div>
