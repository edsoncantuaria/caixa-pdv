{{-- Pagamento em SHEET subindo da borda inferior: 4 chips de método numa linha,
     parcelamento 1x–12x no crédito, pagamento parcial/fiado com resto a receber,
     teclado "reais primeiro" e confirmar em 1 toque. --}}
<div x-cloak class="sheet-backdrop z-[60]" :class="tenderOpen ? 'open' : ''" @click="closeTender()"></div>

<section
    x-cloak
    x-ref="paySheet"
    tabindex="-1"
    data-testid="pay-sheet"
    class="sheet sheet-pay p-5 pb-6"
    :class="tenderOpen ? 'open' : ''"
    role="dialog"
    aria-modal="true"
    aria-labelledby="pay-title"
    :aria-hidden="tenderOpen ? 'false' : 'true'"
    @keydown.escape.window="tenderOpen && closeTender()"
>
    <header class="flex items-center gap-3">
        <h2 id="pay-title" class="mr-auto text-xl font-extrabold tracking-tight">Receber <span class="tabular-nums" x-text="window.formatBrl(totalCents)"></span></h2>
        <button type="button" @click="closeTender()" aria-label="Fechar pagamento" class="h-12 w-12 rounded-full bg-muted text-[19px] text-muted-foreground hover:bg-secondary hover:text-foreground">×</button>
    </header>
    <p class="mt-0.5 text-[13.5px] text-muted-foreground">Toque num método para lançar o que falta, misture formas ou deixe um resto a receber.</p>

    <div class="mt-3.5 flex flex-col gap-2 rounded-[12px] bg-background p-3.5">
        <div class="text-sm font-semibold text-muted-foreground" aria-live="polite">
            Pago <strong class="text-foreground tabular-nums" x-text="window.formatBrl(paidCents)"></strong> de <strong class="text-foreground tabular-nums" x-text="window.formatBrl(totalCents)"></strong><template x-if="remainingCents > 0"><span> · faltam <strong class="text-warning tabular-nums" x-text="window.formatBrl(remainingCents)"></strong></span></template><template x-if="totalCents > 0 && remainingCents === 0"><span class="text-success font-bold"> · venda coberta</span></template>
        </div>
        <div class="progress-track"><i :class="totalCents > 0 && remainingCents === 0 ? 'full' : ''" :style="'width:' + (totalCents > 0 ? Math.min(100, (paidCents / totalCents) * 100) : 0) + '%'"></i></div>
    </div>

    <div class="mt-3.5 grid grid-cols-4 gap-2 max-[480px]:grid-cols-2" role="group" aria-label="Formas de pagamento">
        <button
            type="button"
            @click="launchMethod('cash')"
            :aria-pressed="isLaunched('cash') ? 'true' : 'false'"
            :class="isLaunched('cash') ? 'bg-accent border-primary text-primary-text' : 'bg-card border-[1.5px] border-border hover:border-accent-line'"
            class="flex min-h-14 flex-col items-center justify-center gap-1 rounded-[12px] border text-[13.5px] font-extrabold"
        >
            <span class="h-[9px] w-[9px] rounded-full bg-pay-cash" aria-hidden="true"></span>
            Dinheiro
        </button>
        <button
            type="button"
            @click="launchMethod('pix')"
            :aria-pressed="isLaunched('pix') ? 'true' : 'false'"
            :class="isLaunched('pix') ? 'bg-accent border-primary text-primary-text' : 'bg-card border-[1.5px] border-border hover:border-accent-line'"
            class="flex min-h-14 flex-col items-center justify-center gap-1 rounded-[12px] border text-[13.5px] font-extrabold"
        >
            <span class="h-[9px] w-[9px] rounded-full bg-pay-pix" aria-hidden="true"></span>
            Pix
        </button>
        <button
            type="button"
            @click="launchMethod('debit')"
            :aria-pressed="isLaunched('debit') ? 'true' : 'false'"
            :class="isLaunched('debit') ? 'bg-accent border-primary text-primary-text' : 'bg-card border-[1.5px] border-border hover:border-accent-line'"
            class="flex min-h-14 flex-col items-center justify-center gap-1 rounded-[12px] border text-[13.5px] font-extrabold"
        >
            <span class="h-[9px] w-[9px] rounded-full bg-pay-debit" aria-hidden="true"></span>
            Débito
        </button>
        <button
            type="button"
            @click="launchMethod('credit')"
            :aria-pressed="isLaunched('credit') ? 'true' : 'false'"
            :class="isLaunched('credit') ? 'bg-accent border-primary text-primary-text' : 'bg-card border-[1.5px] border-border hover:border-accent-line'"
            class="flex min-h-14 flex-col items-center justify-center gap-1 rounded-[12px] border text-[13.5px] font-extrabold"
        >
            <span class="h-[9px] w-[9px] rounded-full bg-pay-credit" aria-hidden="true"></span>
            Crédito
        </button>
    </div>

    {{-- Linhas lançadas --}}
    <div class="mt-3 flex flex-col gap-1.5">
        <template x-for="(row, idx) in payRows" :key="row.method">
            <div class="rounded-[12px] bg-background px-3.5 py-2">
                <div class="flex items-center gap-2.5">
                    <span class="h-[9px] w-[9px] shrink-0 rounded-full" :class="{ 'bg-pay-cash': row.method === 'cash', 'bg-pay-pix': row.method === 'pix', 'bg-pay-debit': row.method === 'debit', 'bg-pay-credit': row.method === 'credit' }" aria-hidden="true"></span>
                    <span class="text-sm font-bold" x-text="row.label"></span>
                    <template x-if="row.method === 'cash'">
                        <span class="ml-auto font-mono text-base font-bold tabular-nums" x-text="window.formatPadCents(receivedCents)"></span>
                    </template>
                    <template x-if="row.method !== 'cash'">
                        <input
                            type="text"
                            inputmode="decimal"
                            :value="window.formatPadCents(row.amount_cents)"
                            @input="updateRowAmount(idx, $event.target.value)"
                            :aria-label="'Valor em ' + row.label"
                            class="ml-auto w-28 rounded-[8px] border border-input bg-card px-2 py-1.5 text-right font-mono text-base font-bold tabular-nums focus:border-accent-line focus:outline-none"
                        >
                    </template>
                    <template x-if="row.method === 'pix'">
                        <button type="button" @click="openPixQr()" class="min-h-11 px-1 text-[13px] font-bold text-primary-text hover:underline">QR</button>
                    </template>
                    <button type="button" @click="removeRow(idx)" class="min-h-11 text-[13px] font-bold text-muted-foreground hover:text-destructive">Excluir</button>
                </div>

                {{-- Parcelamento no cartão de crédito (1x a 12x) --}}
                <template x-if="row.method === 'credit'">
                    <div class="mt-2 flex flex-wrap items-center justify-between gap-2 border-t border-border/70 pt-2">
                        <label class="flex items-center gap-2 text-xs font-bold text-muted-foreground">
                            Parcelas
                            <select
                                :value="row.installments || 1"
                                @change="updateRowInstallments(idx, $event.target.value)"
                                aria-label="Parcelas no cartão de crédito"
                                data-testid="credit-installments"
                                class="h-9 rounded-[8px] border border-input bg-card px-2 font-mono text-xs font-bold text-foreground focus:border-accent-line focus:outline-none"
                            >
                                @for($n = 1; $n <= 12; $n++)
                                    <option value="{{ $n }}">{{ $n }}x</option>
                                @endfor
                            </select>
                        </label>
                        <span class="font-mono text-xs font-bold text-primary-text tabular-nums" data-testid="credit-installment-preview" x-text="formatCreditHint(row.amount_cents, row.installments || 1)"></span>
                    </div>
                </template>
            </div>
        </template>
    </div>

    {{-- Zona do dinheiro: troco rápido, recebido, teclado e troco gigante --}}
    <div x-show="cashRow" style="display:none">
        <div class="mt-3.5 flex flex-wrap items-center gap-2">
            <span class="mr-1 text-xs font-extrabold uppercase tracking-[0.1em] text-muted-foreground">Troco rápido</span>
            <button type="button" @click="quickChip('exato')" class="min-h-12 rounded-[999px] border border-border bg-card px-4 font-mono text-[13.5px] font-bold hover:border-accent-line hover:bg-accent">Exato</button>
            <button type="button" @click="quickChip('50')" class="min-h-12 rounded-[999px] border border-border bg-card px-4 font-mono text-[13.5px] font-bold hover:border-accent-line hover:bg-accent">R$ 50</button>
            <button type="button" @click="quickChip('100')" class="min-h-12 rounded-[999px] border border-border bg-card px-4 font-mono text-[13.5px] font-bold hover:border-accent-line hover:bg-accent">R$ 100</button>
        </div>

        <div class="mt-3 flex items-center gap-2.5">
            <label for="pay_received" class="text-[13px] font-bold text-muted-foreground">Recebido</label>
            <input
                id="pay_received"
                type="text"
                inputmode="decimal"
                :value="window.formatPadCents(receivedCents)"
                @input="setReceivedValue($event.target.value)"
                aria-label="Valor recebido em dinheiro"
                class="h-14 min-w-0 flex-1 rounded-[12px] border border-input bg-card px-4 text-right font-mono text-xl font-bold tabular-nums focus:border-accent-line focus:shadow-[0_0_0_3px_rgb(138_90_0_/_0.10)] focus:outline-none"
            >
        </div>

        <div class="mt-3 grid grid-cols-3 gap-2" aria-label="Teclado de valores recebidos em dinheiro">
            @foreach(['7', '8', '9', '4', '5', '6', '1', '2', '3', ',', '0', 'back'] as $k)
                @if($k === 'back')
                    <button type="button" @click="pressPad('back')" aria-label="Apagar último dígito" class="min-h-14 rounded-[12px] border border-border bg-card font-mono text-xl font-bold hover:bg-muted">⌫</button>
                @elseif($k === ',')
                    <button type="button" @click="pressPad(',')" class="min-h-14 rounded-[12px] border border-border bg-card font-mono text-xl font-bold hover:bg-muted">,</button>
                @else
                    <button type="button" @click="pressPad('{{ $k }}')" class="min-h-14 rounded-[12px] border border-border bg-card font-mono text-xl font-bold hover:bg-muted">{{ $k }}</button>
                @endif
            @endforeach
        </div>

        <div x-show="remainingCents === 0" class="mt-3.5 flex items-baseline justify-between gap-2.5 rounded-[12px] bg-accent p-4">
            <span class="flex flex-col gap-0.5 text-sm font-extrabold text-primary-text">
                Troco a devolver
                <small class="text-xs font-semibold text-muted-foreground">Antes de confirmar — ninguém faz conta de cabeça</small>
            </span>
            <span class="text-[44px] font-extrabold leading-none tabular-nums tracking-tight max-[480px]:text-4xl" data-testid="pay-change"><small class="mr-1 text-[21px] font-bold text-muted-foreground">R$</small><span x-text="(changeCents / 100).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })"></span></span>
        </div>
    </div>

    {{-- Pagamento parcial / Fiado (resto a receber) --}}
    <div x-show="remainingCents > 0" style="display:none" class="mt-3.5">
        <button
            type="button"
            @click="togglePartialMode()"
            :aria-pressed="allowPartial ? 'true' : 'false'"
            data-testid="toggle-receivable"
            :class="allowPartial ? 'border-primary bg-accent text-primary-text' : 'border-border bg-card text-foreground hover:border-accent-line'"
            class="flex min-h-12 w-full items-center justify-between gap-2 rounded-[12px] border px-3.5 text-sm font-extrabold"
        >
            <span x-text="paidCents === 0 ? 'Vender fiado (sem entrada)' : 'Deixar resto a receber · ' + window.formatBrl(remainingCents)"></span>
            <span class="text-xs font-bold" x-text="allowPartial ? 'Ativo' : 'Ativar'"></span>
        </button>

        <div x-show="allowPartial" style="display:none" class="mt-2.5 space-y-3 rounded-[12px] border border-border bg-background p-3.5" data-testid="receivable-box">
            <div>
                <label for="pay_customer_name" class="block text-xs font-extrabold text-foreground">
                    Nome do cliente <span class="text-destructive">*</span>
                </label>
                <input
                    id="pay_customer_name"
                    x-ref="payCustomerInput"
                    type="text"
                    x-model="customerName"
                    maxlength="120"
                    placeholder="Obrigatório para saldo a receber"
                    data-testid="pay-customer-name"
                    class="mt-1 h-11 w-full rounded-[10px] border border-input bg-card px-3 text-sm font-semibold focus:border-accent-line focus:outline-none"
                >
            </div>

            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label for="receivable_count" class="block text-xs font-bold text-muted-foreground">Parcelas do resto</label>
                    <select
                        id="receivable_count"
                        :value="receivableCount"
                        @change="setReceivableCount($event.target.value)"
                        data-testid="receivable-count"
                        class="mt-1 h-11 w-full rounded-[10px] border border-input bg-card px-2.5 font-mono text-sm font-bold focus:border-accent-line focus:outline-none"
                    >
                        @for($n = 1; $n <= 12; $n++)
                            <option value="{{ $n }}">{{ $n }}x</option>
                        @endfor
                    </select>
                </div>
                <div>
                    <label for="receivable_due" class="block text-xs font-bold text-muted-foreground">1º vencimento</label>
                    <input
                        id="receivable_due"
                        type="date"
                        :value="receivableFirstDue"
                        @change="setReceivableFirstDue($event.target.value)"
                        data-testid="receivable-due-date"
                        class="mt-1 h-11 w-full rounded-[10px] border border-input bg-card px-2.5 font-mono text-sm font-bold focus:border-accent-line focus:outline-none"
                    >
                </div>
            </div>

            <div class="space-y-1.5 border-t border-border/70 pt-2.5">
                <div class="text-[11px] font-extrabold uppercase tracking-[0.08em] text-muted-foreground">Parcelas a receber</div>
                <template x-for="inst in receivablePlan" :key="inst.number">
                    <div class="flex items-center justify-between gap-2 text-xs">
                        <span class="font-mono font-bold text-muted-foreground" x-text="inst.number + '/' + inst.total_installments"></span>
                        <input
                            type="date"
                            :value="inst.due_date"
                            @change="setReceivableItemDue(inst.number, $event.target.value)"
                            :aria-label="'Vencimento da parcela ' + inst.number"
                            class="h-8 rounded-[8px] border border-input bg-card px-2 font-mono text-xs font-semibold"
                        >
                        <strong class="ml-auto font-mono text-sm font-extrabold tabular-nums" x-text="window.formatBrl(inst.amount_cents)"></strong>
                    </div>
                </template>
            </div>
        </div>
    </div>

    <div
        x-show="errorMsg"
        style="display:none"
        role="alert"
        data-testid="pay-error"
        class="mt-3 rounded-[10px] border border-destructive/30 bg-destructive/10 px-3 py-2 text-xs font-bold text-destructive"
        x-text="errorMsg"
    ></div>

    <p class="mt-2.5 min-h-[1.4em] text-[13px] font-semibold text-muted-foreground" aria-live="polite" data-testid="pay-hint" x-text="remainingCents === 0 ? 'Tudo certo — confirme para registrar a venda e imprimir o recibo.' : (allowPartial ? (paidCents === 0 ? 'Fiado: todo o valor fica em A receber no nome do cliente.' : 'Entrada de ' + window.formatBrl(paidCents) + ' entra no caixa; ' + window.formatBrl(remainingCents) + ' vai para A receber.') : 'Faltam ' + window.formatBrl(remainingCents) + ': lance outro método ou ative o saldo a receber.')"></p>

    <button
        type="button"
        @click="finalizeSale()"
        :disabled="!canConfirmSale"
        data-testid="pay-confirm"
        class="mt-3 h-14 w-full rounded-[12px] bg-primary text-base font-extrabold text-primary-foreground transition hover:bg-primary-hover active:translate-y-px disabled:cursor-not-allowed disabled:bg-muted disabled:text-muted-foreground disabled:shadow-[inset_0_0_0_1px_var(--color-border)]"
        x-text="submitting ? 'Finalizando...' : (remainingCents === 0 ? 'Confirmar venda · ' + window.formatBrl(totalCents) : (allowPartial ? (paidCents === 0 ? 'Confirmar fiado · ' + window.formatBrl(remainingCents) : 'Confirmar parcial · recebe ' + window.formatBrl(paidCents)) : 'Faltam ' + window.formatBrl(remainingCents) + ' para fechar a venda'))"
    ></button>
</section>
