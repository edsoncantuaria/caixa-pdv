import { confirmAction } from '../lib/confirm';
import { findProductByCode } from './catalog';

export const cartActions = {
    addProduct(product) {
        this.errorMsg = '';
        const existing = this.cart.find((item) => item.product_id === product.id);
        if (existing) {
            existing.qty += 1;
            return;
        }

        this.cart.push({
            product_id: product.id,
            name: product.display_name,
            price_cents: product.price_cents,
            qty: 1,
        });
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

    handleSearchEnter() {
        const term = this.search.trim();
        const exact = findProductByCode(this.products, term);
        if (exact) {
            this.addProduct(exact);
            this.search = '';
            return;
        }

        if (this.filteredProducts.length === 1) {
            this.addProduct(this.filteredProducts[0]);
            this.search = '';
        }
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
        this.payments = [];
        this.discountInput = '';
        this.customerName = '';
        this.showDiscount = false;
        this.showCustomer = false;
        this.tenderOpen = false;
        this.errorMsg = '';
    },
};
