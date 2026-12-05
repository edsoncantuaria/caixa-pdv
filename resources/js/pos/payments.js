import { applyKeypadKey, parsePaymentInputCents } from '../lib/money';

const METHOD_LABELS = {
    cash: 'Dinheiro',
    pix: 'Pix',
    debit: 'Débito',
    credit: 'Crédito',
    voucher: 'Vale',
    other: 'Outro',
};

export const paymentActions = {
    openTender() {
        if (!this.registerOpen) {
            this.errorMsg = 'Abra o caixa antes de cobrar.';
            return;
        }
        if (this.cart.length === 0) return;
        this.errorMsg = '';
        this.mobileCartOpen = false;
        this.tenderOpen = true;
    },

    keypadPress(key) {
        this.paymentInput = applyKeypadKey(this.paymentInput, key);
    },

    addPayment(centsOverride = null) {
        this.errorMsg = '';
        let amount = centsOverride;
        if (amount === null) {
            const parsed = parsePaymentInputCents(this.paymentInput);
            amount = parsed === null ? this.remainingCents : parsed;
        }
        if (!amount || Number.isNaN(amount) || amount <= 0) return;

        this.payments.push({ method: this.activeMethod, amount_cents: amount });
        this.paymentInput = '';
    },

    removePayment(index) {
        this.payments.splice(index, 1);
    },

    methodLabel(method) {
        return METHOD_LABELS[method] || method;
    },

    async openPixQr() {
        const amount = this.remainingCents > 0 ? this.remainingCents : this.totalCents;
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
        return this.payments.length > 0
            ? [...this.payments]
            : [{ method: this.activeMethod, amount_cents: this.totalCents }];
    },
};
