import { confirmAction } from '../lib/confirm';
import { findProductByCode } from './catalog';

export const cartActions = {
    addProduct(product) {
        this.errorMsg = '';
        const existing = this.cart.find((item) => item.product_id === product.id);
        if (existing) {
            existing.qty += 1;
        } else {
            this.cart.push({
                product_id: product.id,
                name: product.display_name,
                price_cents: product.price_cents,
                qty: 1,
            });
        }

        window.dispatchEvent(new CustomEvent('pos-toast', {
            detail: `${product.display_name} adicionado · R$ ${(product.price_cents / 100).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`,
        }));
    },

    scanCode(code) {
        const clean = String(code || '').trim();
        if (!clean) return;

        const found = findProductByCode(this.products, clean);
        if (found) {
            this.addProduct(found);
            this.search = '';
            return;
        }

        this.errorMsg = `Código "${clean}" não encontrado no catálogo.`;
    },

    /* Enter na busca bipa e vende: adiciona o 1º resultado (a lista ao vivo
       já mostrou as opções; setas navegam) e limpa o campo. */
    handleSearchEnter() {
        const term = this.search.trim();
        if (!term) return;

        const exact = findProductByCode(this.products, term);
        const target = exact || this.filteredProducts[0];
        if (!target) return;

        this.addProduct(target);
        this.search = '';
        this.activeResult = 0;
    },

    moveActiveResult(delta) {
        const total = this.searchResults.length;
        if (total === 0) return;
        this.activeResult = Math.min(total - 1, Math.max(0, this.activeResult + delta));
    },

    pickActiveResult() {
        const target = this.searchResults[this.activeResult];
        if (!target) {
            this.handleSearchEnter();
            return;
        }
        this.addProduct(target);
        this.search = '';
        this.activeResult = 0;
    },

    incQty(index) {
        this.cart[index].qty += 1;
    },

    decQty(index) {
        if (this.cart[index].qty <= 1) {
            this.cart.splice(index, 1);
            return;
        }
        this.cart[index].qty -= 1;
    },

    qtyInCart(productId) {
        const found = this.cart.find((item) => item.product_id === productId);

        return found ? found.qty : 0;
    },

    removeCartItem(index) {
        this.cart.splice(index, 1);
    },

    /* Desconto rápido 5%/10%: toca de novo para tirar. */
    setQuickDiscount(pct) {
        if (this.discountMode === 'pct' && this.discountInput === String(pct)) {
            this.discountInput = '';
            return;
        }
        this.discountMode = 'pct';
        this.discountInput = String(pct);
    },

    async askClear() {
        const confirmed = await confirmAction({
            title: 'Limpar a sacola?',
            text: 'Os itens adicionados serão removidos. Nenhuma venda é registrada.',
            confirmLabel: 'Limpar sacola',
            tone: 'danger',
        });
        if (confirmed) this.clearCart();
    },

    clearCart() {
        this.cart = [];
        this.payRows = [];
        this.cashPad = { int: '', frac: '', inFrac: false, fresh: false };
        this.allowPartial = false;
        this.receivableCount = 1;
        this.receivableCustomDates = {};
        this.discountInput = '';
        this.customerName = '';
        this.showDiscount = false;
        this.showCustomer = false;
        this.tenderOpen = false;
        this.activeResult = 0;
        this.errorMsg = '';
    },
};
