import { calculatePaidCents, formatBrl } from '../lib/money';

function buildSalePayload(terminal, payments) {
    return {
        client_uuid: crypto.randomUUID ? crypto.randomUUID() : `pos-${Date.now()}-${Math.random().toString(16).slice(2)}`,
        discount_cents: terminal.discountCents,
        customer_name: terminal.customerName.trim() || null,
        items: terminal.cart.map((item) => ({
            product_id: item.product_id,
            qty: item.qty,
            unit_price_cents: item.price_cents,
        })),
        payments,
        sold_at: new Date().toISOString(),
    };
}

function applyLocalStockReduction(products, payload) {
    for (const item of payload.items) {
        const product = products.find((candidate) => candidate.id === item.product_id);
        if (!product || !product.track_stock) continue;

        product.stock_qty = Math.max(0, product.stock_qty - item.qty);
        product.low_stock = product.stock_qty <= product.min_stock_qty;
    }
}

export const checkoutActions = {
    async finalizeSale() {
        if (!this.registerOpen) {
            this.errorMsg = 'Abra o caixa antes de finalizar uma venda.';
            return;
        }
        if (this.cart.length === 0 || this.submitting) return;

        const finalPayments = this.resolveFinalPayments();
        const paid = calculatePaidCents(finalPayments);
        if (paid < this.totalCents) {
            this.errorMsg = `Falta pagar ${formatBrl(this.totalCents - paid)}.`;
            return;
        }

        const payload = buildSalePayload(this, finalPayments);
        if (!this.online) {
            this.finishOfflineSale(payload);
            return;
        }

        await this.submitSale(payload);
    },

    finishOfflineSale(payload) {
        this.enqueueOffline(payload);
        this.clearCart();
        this.mobileCartOpen = false;
        window.dispatchEvent(new CustomEvent('pos-toast', { detail: 'Venda salva offline. Será sincronizada ao reconectar.' }));
    },

    async submitSale(payload) {
        this.submitting = true;
        this.errorMsg = '';
        try {
            const response = await fetch(this.checkoutUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrf, Accept: 'application/json' },
                body: JSON.stringify(payload),
            });
            const data = await response.json();
            if (!response.ok || !data.ok) {
                this.errorMsg = data.error || data.message || 'Erro ao finalizar a venda.';
                return;
            }

            applyLocalStockReduction(this.products, payload);
            this.lastSale = data.sale;
            this.clearCart();
            this.mobileCartOpen = false;
            window.dispatchEvent(new CustomEvent('pos-toast', { detail: `Venda ${data.sale.code} concluída!` }));
        } catch {
            this.enqueueOffline(payload);
            this.clearCart();
            this.mobileCartOpen = false;
            window.dispatchEvent(new CustomEvent('pos-toast', { detail: 'Sem resposta do servidor. Venda salva na fila offline.' }));
        } finally {
            this.submitting = false;
        }
    },
};
