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

export function createCashCloseForm(config) {
    return {
        exp: config.exp,
        counted: config.counted,
        hide: config.hide,
        bills: emptyBills(),
        coins: '',
        reason: config.reason,
        registerCode: config.registerCode,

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

        async askClose(form) {
            const difference = this.totalDiff;
            const message = this.hide
                ? 'Fechamento cego: a diferença será calculada ao fechar e registrada no histórico.'
                : (difference === 0
                    ? 'O caixa bateu sem diferença.'
                    : 'Há diferença de ' + this.fmt(difference) + ', que será registrada com a justificativa informada.');

            const confirmed = await window.posConfirm({
                title: `Fechar e travar o caixa #${this.registerCode}?`,
                text: message + ' O turno entra no histórico e não pode ser reaberto.',
                confirmLabel: 'Fechar caixa',
            });

            if (confirmed) form.submit();
        },
    };
}
