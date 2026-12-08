import { defaultDueDateIso } from '../lib/installments';
import {
    applyPadKey,
    buildSalePayments,
    centsToPad,
    createKeypadPad,
    parsePaymentInputCents,
} from '../lib/money';

const METHOD_LABELS = {
    cash: 'Dinheiro',
    pix: 'Pix',
    debit: 'Débito',
    credit: 'Crédito',
    voucher: 'Vale',
    other: 'Outro',
};

/* Métodos do sheet de pagamento (v4): quatro chips numa linha. */
export const SHEET_METHODS = [
    ['cash', 'Dinheiro'],
    ['pix', 'Pix'],
    ['debit', 'Débito'],
    ['credit', 'Crédito'],
];

export const paymentActions = {
    openTender() {
        if (!this.registerOpen) {
            this.errorMsg = 'Abra o caixa antes de cobrar.';
            return;
        }
        if (this.cart.length === 0) return;

        this.errorMsg = '';
        this.mobileCartOpen = false;
        this.pixModal = null;
        this.payRows = [];
        this.cashPad = createKeypadPad();
        this.allowPartial = false;
        this.receivableCount = 1;
        this.receivableFirstDue = defaultDueDateIso(30);
        this.receivableCustomDates = {};
        this.tenderOpen = true;
        this.$nextTick(() => {
            window.measureFixedBars?.();
            this.$refs.paySheet?.focus({ preventScroll: true });
        });
    },

    closeTender() {
        this.tenderOpen = false;
    },

    /* Lança o método com o que falta. Venda coberta ou método repetido
       não faz nada — sem redistribuir silenciosamente. */
    launchMethod(method) {
        const falta = this.remainingCents;
        if (falta <= 0) return;
        if (this.payRows.some((row) => row.method === method)) return;

        const row = { method, label: this.methodLabel(method), amount_cents: falta };
        if (method === 'credit') {
            row.installments = 1;
        }
        this.payRows.push(row);
        if (method === 'cash') {
            // Sugestão substituível: nasce com o que falta e o primeiro dígito substitui.
            this.cashPad = centsToPad(falta, true);
        }
        if (this.remainingCents === 0) {
            this.allowPartial = false;
        }
    },

    updateRowInstallments(index, raw) {
        const row = this.payRows[index];
        if (!row || row.method !== 'credit') return;
        const parsed = Math.min(12, Math.max(1, parseInt(raw, 10) || 1));
        row.installments = parsed;
    },

    togglePartialMode() {
        this.errorMsg = '';
        this.allowPartial = !this.allowPartial;
        if (this.allowPartial) {
            this.receivableCustomDates = {};
            if (!this.receivableFirstDue) {
                this.receivableFirstDue = defaultDueDateIso(30);
            }
            this.$nextTick(() => {
                this.$refs.payCustomerInput?.focus({ preventScroll: true });
            });
        }
    },

    setReceivableCount(raw) {
        this.receivableCount = Math.min(12, Math.max(1, parseInt(raw, 10) || 1));
        this.receivableCustomDates = {};
    },

    setReceivableFirstDue(iso) {
        this.receivableFirstDue = iso || defaultDueDateIso(30);
        this.receivableCustomDates = {};
    },

    setReceivableItemDue(number, iso) {
        if (!iso) return;
        this.receivableCustomDates = { ...this.receivableCustomDates, [number]: iso };
    },

    isLaunched(method) {
        return this.payRows.some((row) => row.method === method);
    },

    pressPad(key) {
        this.cashPad = applyPadKey(this.cashPad, key);
    },

    setReceivedValue(raw) {
        const parsed = parsePaymentInputCents(raw);
        this.cashPad = centsToPad(parsed === null ? 0 : parsed, false);
    },

    /* Chips de troco rápido: preenchem o recebido. */
    quickChip(kind) {
        if (!this.cashRow) return;
        const cents = kind === 'exato' ? this.cashRow.amount_cents : Number(kind) * 100;
        this.cashPad = centsToPad(cents, false);
    },

    updateRowAmount(index, raw) {
        const row = this.payRows[index];
        if (!row || row.method === 'cash') return;
        const parsed = parsePaymentInputCents(raw);
        row.amount_cents = parsed === null ? 0 : Math.max(0, parsed);
    },

    removeRow(index) {
        const [removed] = this.payRows.splice(index, 1);
        if (removed && removed.method === 'cash') {
            this.cashPad = createKeypadPad();
        }
    },

    methodLabel(method) {
        return METHOD_LABELS[method] || method;
    },

    async openPixQr() {
        const pixRow = this.payRows.find((row) => row.method === 'pix');
        const amount = pixRow ? pixRow.amount_cents : (this.remainingCents > 0 ? this.remainingCents : this.totalCents);
        if (amount <= 0) return;

        try {
            const response = await fetch(this.pixUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrf, Accept: 'application/json' },
                body: JSON.stringify({ amount_cents: amount }),
            });
            const data = await response.json();
            if (data.status === 'unconfigured') {
                this.errorMsg = 'Configure sua chave Pix em Configurações para gerar QR Code.';
                return;
            }
            this.pixModal = { ...data, amount_cents: amount };
        } catch {
            this.errorMsg = 'Não foi possível gerar o QR Pix (verifique a conexão).';
        }
    },

    async kickDrawer() {
        try {
            const response = await fetch(this.drawerUrl, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': this.csrf, Accept: 'application/json' },
            });
            const data = await response.json();
            if (data.ok && 'serial' in navigator && window._posSerialWriter) {
                const bytes = Uint8Array.from(atob(data.escpos_base64), (character) => character.charCodeAt(0));
                await window._posSerialWriter.write(bytes);
            }
            window.dispatchEvent(new CustomEvent('pos-toast', { detail: 'Comando de gaveta registrado na auditoria.' }));
        } catch {
            this.errorMsg = 'Falha ao acionar gaveta.';
        }
    },

    resolveFinalPayments() {
        if (this.payRows.length === 0) {
            if (this.allowPartial) {
                return [];
            }
            return [{ method: 'cash', amount_cents: this.totalCents }];
        }

        // A linha de dinheiro registra o que foi recebido; o troco sai daí.
        return buildSalePayments(this.payRows, this.receivedCents).filter((p) => p.amount_cents > 0);
    },
};
