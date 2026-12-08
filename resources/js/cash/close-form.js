import {
    calculateDifferenceCents,
    formatBrl,
    parseCashAmountCents,
    sumBillsCents,
    sumCountedCents,
} from '../lib/money';

const BILL_VALUES = [200, 100, 50, 20, 10, 5, 2];

function emptyBills() {
    return Object.fromEntries(BILL_VALUES.map((value) => [value, 0]));
}

/* Decompõe o esperado em notas (greedy) para a contagem abrir preenchida:
   contar é o trabalho da tela, então ela já começa no exemplo do dia. */
function billsFromExpected(expectedCents) {
    let rest = Math.max(0, Math.round(expectedCents));
    const bills = emptyBills();
    for (const value of BILL_VALUES) {
        const cents = value * 100;
        bills[value] = Math.floor(rest / cents);
        rest -= bills[value] * cents;
    }

    return { bills, coinsLeft: rest };
}

export function createCashCloseForm(config) {
    return {
        exp: config.exp,
        counted: config.counted,
        hide: config.hide,
        bills: emptyBills(),
        coins: '',
        reason: config.reason,
        registerCode: config.registerCode,
        sheetOpen: false,
        sheetMode: 'direct',
        busy: false,

        init() {
            // Contagem abre preenchida com o esperado do dia (ex.: 279,00).
            const expectedCash = this.hide ? 0 : (this.exp.cash ?? 0);
            const { bills, coinsLeft } = billsFromExpected(expectedCash);
            this.bills = bills;
            this.coins = coinsLeft > 0 ? (coinsLeft / 100).toFixed(2).replace('.', ',') : '';
            this.applyBills();
        },

        parse: parseCashAmountCents,

        diff(method) {
            return parseCashAmountCents(this.counted[method]) - this.exp[method];
        },

        get totalDiff() {
            return calculateDifferenceCents(this.exp, this.counted, parseCashAmountCents);
        },

        get totalCounted() {
            return sumCountedCents(this.counted, parseCashAmountCents);
        },

        get expectedCashCents() {
            return this.exp.cash ?? 0;
        },

        get countedCashCents() {
            return parseCashAmountCents(this.counted.cash);
        },

        fmt(cents) {
            return formatBrl(cents);
        },

        applyBills() {
            this.counted.cash = (sumBillsCents(this.bills, this.coins) / 100).toFixed(2).replace('.', ',');
        },

        get billsTotal() {
            return sumBillsCents(this.bills, this.coins);
        },

        diffClass(cents) {
            return cents === 0 ? 'text-success' : 'text-destructive';
        },

        /* Fechar de verdade: sem diferença abre confirmação direta; com
           diferença, o sheet exige motivo antes de habilitar o botão. */
        askClose() {
            const difference = this.totalDiff;
            this.sheetMode = !this.hide && difference === 0 ? 'direct' : 'motivo';
            if (this.hide) this.sheetMode = 'cego';
            if (this.sheetMode === 'motivo') this.reason = '';
            this.sheetOpen = true;
        },

        closeSheet() {
            this.sheetOpen = false;
        },

        get canConfirm() {
            if (this.busy) return false;
            if (this.sheetMode === 'motivo') {
                return this.reason.trim().length > 0;
            }

            return true;
        },

        get sheetTitle() {
            if (this.sheetMode === 'cego') return `Fechamento cego · caixa #${this.registerCode}`;
            if (this.sheetMode === 'motivo') return 'Fechar com diferença';

            return `Fechar caixa #${this.registerCode}`;
        },

        get sheetHint() {
            if (this.sheetMode === 'cego') {
                return 'A diferença é calculada ao fechar e fica registrada no histórico. A justificativa é obrigatória se houver diferença.';
            }
            if (this.sheetMode === 'motivo') {
                return 'A justificativa é obrigatória e fica registrada no histórico.';
            }

            return 'O turno fica travado no histórico — depois de fechado, não reabre.';
        },

        /* O clique submete o form na mão: marcar busy desabilita o botão
           antes da ação de submit e o navegador cancela o envio. */
        confirmClose($event) {
            if (!this.canConfirm) {
                $event.preventDefault();
                return;
            }
            $event.preventDefault();
            this.busy = true;
            $event.target.form?.submit();
        },

        /* Valor contado digitado por forma de pagamento: a faixa de
           cédulas acompanha o total (mesma fonte do herói). */
        syncBillsFromCounted() {
            const cents = parseCashAmountCents(this.counted.cash);
            const { bills, coinsLeft } = billsFromExpected(cents);
            this.bills = bills;
            this.coins = coinsLeft > 0 ? (coinsLeft / 100).toFixed(2).replace('.', ',') : '';
        },
    };
}
