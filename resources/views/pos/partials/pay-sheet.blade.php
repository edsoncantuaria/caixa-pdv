{{-- Pagamento em SHEET subindo da borda inferior (não modal central): 4 chips de
     método numa linha, troco rápido, teclado "reais primeiro", troco gigante e
     confirmar em 1 toque. No mobile o sheet PARA ANTES da barra fixa. --}}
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
    <p class="mt-0.5 text-[13.5px] text-muted-foreground">Toque num método para lançar o que falta. Dá para misturar: parte no Pix, parte no dinheiro, o resto no cartão.</p>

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

    {{-- Linhas lançadas: cada método cobre uma parte; excluir devolve o método --}}
    <div class="mt-3 flex flex-col gap-1.5">
        <template x-for="(row, idx) in payRows" :key="row.method">
            <div class="flex items-center gap-2.5 rounded-[12px] bg-background px-3.5 py-2">
                <span class="h-[9px] w-[9px] shrink-0 rounded-full" :class="{ 'bg-pay-cash': row.method === 'cash', 'bg-pay-pix': row.method === 'pix', 'bg-pay-debit': row.method === 'debit', 'bg-pay-credit': row.method === 'credit' }" aria-hidden="true"></span>
                <span class="text-sm font-bold" x-text="row.label"></span>
                <template x-if="row.method === 'cash'">
                    <span class="ml-auto font-mono text-base font-bold tabular-nums" x-text="window.formatPadCents(row.amount_cents)"></span>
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

        <div class="mt-3.5 flex items-baseline justify-between gap-2.5 rounded-[12px] bg-accent p-4">
            <span class="flex flex-col gap-0.5 text-sm font-extrabold text-primary-text">
                Troco a devolver
                <small class="text-xs font-semibold text-muted-foreground">Antes de confirmar — ninguém faz conta de cabeça</small>
            </span>
            <span class="text-[44px] font-extrabold leading-none tabular-nums tracking-tight max-[480px]:text-4xl" data-testid="pay-change"><small class="mr-1 text-[21px] font-bold text-muted-foreground">R$</small><span x-text="(changeCents / 100).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })"></span></span>
        </div>
    </div>

    <p class="mt-2.5 min-h-[1.4em] text-[13px] font-semibold text-muted-foreground" aria-live="polite" data-testid="pay-hint" x-text="remainingCents > 0 ? 'Faltam ' + window.formatBrl(remainingCents) + ': lance outro método (Pix, débito ou crédito) ou ajuste os valores das linhas.' : 'Tudo certo — confirme para registrar a venda e imprimir o recibo.'"></p>

    <button
        type="button"
        @click="finalizeSale()"
        :disabled="submitting || remainingCents > 0 || totalCents <= 0"
        data-testid="pay-confirm"
        class="mt-3 h-14 w-full rounded-[12px] bg-primary text-base font-extrabold text-primary-foreground transition hover:bg-primary-hover active:translate-y-px disabled:cursor-not-allowed disabled:bg-muted disabled:text-muted-foreground disabled:shadow-[inset_0_0_0_1px_var(--color-border)]"
        x-text="submitting ? 'Finalizando...' : (remainingCents > 0 ? 'Faltam ' + window.formatBrl(remainingCents) + ' para fechar a venda' : 'Confirmar venda · ' + window.formatBrl(totalCents))"
    ></button>
</section>
