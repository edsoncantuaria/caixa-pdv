{{-- Cobrança: formas de pagamento, valores rápidos, teclado e resumo --}}
<div x-show="tenderOpen" x-transition class="fixed inset-0 z-50 flex items-center justify-center bg-foreground/50 p-4 backdrop-blur-xs" style="display:none" @click.self="tenderOpen = false">
    <div data-testid="tender-modal" class="grid w-full max-w-4xl overflow-hidden rounded-[16px] border border-border bg-card shadow-float md:grid-cols-[1.25fr_1fr]">
        <div class="space-y-5 p-6">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-bold tracking-tight">Forma de pagamento</h2>
                <button type="button" @click="tenderOpen = false" class="rounded-[8px] px-2.5 py-1 text-sm font-semibold text-muted-foreground hover:bg-muted">ESC para voltar</button>
            </div>

            <div x-show="errorMsg" class="rounded-[12px] border border-destructive/30 bg-destructive/10 px-3 py-2 text-xs font-semibold text-destructive" role="alert" x-text="errorMsg" style="display:none"></div>

            <div class="grid grid-cols-3 gap-2.5">
                @foreach([
                    'pix' => 'Pix',
                    'cash' => 'Dinheiro',
                    'debit' => 'Débito',
                    'credit' => 'Crédito',
                    'voucher' => 'Vale',
                    'other' => 'Outro',
                ] as $key => $label)
                    <button
                        type="button"
                        @click="activeMethod = '{{ $key }}'"
                        :class="activeMethod === '{{ $key }}' ? 'bg-primary text-primary-foreground border-primary shadow-sm' : 'bg-background text-foreground border-border hover:border-primary/60'"
                        class="flex h-16 flex-col items-center justify-center gap-1 rounded-[8px] border text-sm font-semibold transition"
                    >
                        <span>{{ $label }}</span>
                    </button>
                @endforeach
            </div>

            <div x-show="activeMethod === 'pix'" class="flex items-center justify-between rounded-[8px] border border-border bg-background px-4 py-3">
                <div class="text-xs">
                    <div class="font-bold">QR Code Pix (BR Code)</div>
                    <div class="text-muted-foreground">Gera o código com o valor restante</div>
                </div>
                <button type="button" @click="openPixQr()" class="h-9 rounded-[8px] border border-primary bg-primary/12 px-3.5 text-sm font-semibold text-primary-text">
                    Mostrar QR Pix
                </button>
            </div>

            <div class="space-y-2">
                <div class="text-sm font-semibold text-muted-foreground">Valores rápidos</div>
                <div class="flex flex-wrap gap-2">
                    <template x-for="bill in quickBills" :key="bill">
                        <button type="button" @click="addPayment(bill)" class="h-9 rounded-[999px] border border-border bg-background px-3.5 text-sm font-semibold hover:border-primary" x-text="(bill === (remainingCents || totalCents) ? 'Exato ' : '') + window.formatBrl(bill)"></button>
                    </template>
                </div>
            </div>

            <div class="space-y-2.5">
                <div class="flex gap-2">
                    <input
                        x-model="paymentInput"
                        @keydown.enter.prevent="addPayment()"
                        placeholder="Valor parcial ou recebido"
                        aria-label="Valor parcial ou recebido"
                        class="h-11 flex-1 rounded-[8px] border border-input bg-background px-3.5 text-base font-bold tabular-nums"
                    >
                    <button type="button" @click="addPayment()" class="h-11 rounded-[8px] border border-primary bg-primary/12 px-4 text-sm font-semibold text-primary-text hover:bg-primary/20">
                        + Somar
                    </button>
                </div>

                <div class="grid grid-cols-3 gap-2 rounded-[16px] bg-background p-2.5">
                    @foreach(['1','2','3','4','5','6','7','8','9','00','0'] as $k)
                        <button type="button" @click="keypadPress('{{ $k }}')" class="h-11 rounded-[8px] border border-border bg-card text-sm font-bold hover:bg-muted active:scale-95">{{ $k }}</button>
                    @endforeach
                    <button type="button" @click="keypadPress('back')" aria-label="Apagar dígito" class="h-11 rounded-[8px] border border-border bg-card text-sm font-bold text-destructive hover:bg-muted">⌫</button>
                </div>
            </div>
        </div>

        <div class="flex flex-col justify-between border-t border-border bg-muted/50 p-6 md:border-t-0 md:border-l">
            <div class="space-y-4">
                <div class="flex items-baseline justify-between border-b border-border pb-3">
                    <span class="text-sm font-semibold text-muted-foreground">Total da venda</span>
                    <span class="text-2xl font-bold tracking-tight tabular-nums" x-text="window.formatBrl(totalCents)"></span>
                </div>

                <div class="rounded-[16px] border border-border bg-card p-4 space-y-2.5">
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-bold">Pagamentos lançados</span>
                        <span class="rounded-[999px] bg-primary/12 px-2.5 py-0.5 text-[11px] font-bold text-primary-text" x-text="payments.length > 1 ? 'Misto' : (payments.length === 1 ? '1 forma' : 'Integral')"></span>
                    </div>

                    <div x-show="payments.length === 0" class="text-xs text-muted-foreground">
                        Clique em "+ Somar" para dividir, ou confirme direto o valor integral em <strong x-text="methodLabel(activeMethod)"></strong>.
                    </div>

                    <template x-for="(p, idx) in payments" :key="idx">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-bold" x-text="methodLabel(p.method)"></span>
                            <div class="flex items-center gap-2">
                                <span class="font-bold tabular-nums" x-text="window.formatBrl(p.amount_cents)"></span>
                                <button type="button" @click="removePayment(idx)" aria-label="Remover pagamento" class="rounded-[6px] px-1.5 py-0.5 font-bold text-destructive hover:bg-destructive/10">×</button>
                            </div>
                        </div>
                    </template>

                    <div class="flex justify-between border-t border-border pt-2.5 text-sm font-semibold">
                        <span>Saldo restante</span>
                        <span class="tabular-nums" :class="remainingCents > 0 ? 'text-warning' : 'text-success'" x-text="window.formatBrl(payments.length === 0 ? 0 : remainingCents)"></span>
                    </div>
                </div>

                <div x-show="changeCents > 0" class="rounded-[12px] bg-success p-4 text-center text-primary-foreground shadow-sm" style="display:none">
                    <div class="text-sm font-semibold">Troco a devolver</div>
                    <div class="mt-1 text-3xl font-bold tracking-tight tabular-nums" x-text="window.formatBrl(changeCents)"></div>
                </div>
            </div>

            <div class="mt-6 space-y-2">
                <button
                    type="button"
                    @click="finalizeSale()"
                    :disabled="submitting"
                    class="flex h-14 w-full flex-col items-center justify-center rounded-[8px] bg-primary text-primary-foreground transition hover:brightness-95 disabled:opacity-50"
                >
                    <span class="text-sm font-bold" x-text="submitting ? 'Finalizando...' : 'Confirmar e emitir recibo'"></span>
                    <span class="text-[11px]">Atalho F4</span>
                </button>
            </div>
        </div>
    </div>
</div>
