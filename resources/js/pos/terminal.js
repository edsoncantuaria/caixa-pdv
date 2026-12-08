import {
    buildInstallmentSchedule,
    defaultDueDateIso,
    formatCreditInstallmentHint,
    formatIsoDateBr,
} from '../lib/installments';
import {
    buildSalePayments,
    calculateCashChangeCents,
    calculateDiscountCents,
    calculatePaidCents,
    calculateRemainingCents,
    calculateSubtotalCents,
    calculateTotalCents,
    countCartItems,
    padToCents,
} from '../lib/money';
import { filterProducts } from './catalog';
import { cartActions } from './cart';
import { cameraActions } from './camera';
import { checkoutActions } from './checkout';
import { offlineActions } from './offline';
import { paymentActions } from './payments';
import { cacheCatalog, registerConnectivityListeners, registerTerminalShortcuts } from './shortcuts';

const FAVORITES_LIMIT = 6;

export function createPosTerminal(config) {
    return {
        products: config.products || [],
        registerOpen: Boolean(config.registerOpen),
        csrf: config.csrf,
        checkoutUrl: config.checkoutUrl,
        syncUrl: config.syncUrl,
        pixUrl: config.pixUrl,
        drawerUrl: config.drawerUrl,
        search: '',
        selectedCategory: 'all',
        cart: [],
        discountMode: 'brl',
        discountInput: '',
        customerName: '',
        showDiscount: false,
        showCustomer: false,
        tenderOpen: false,
        payRows: [],
        cashPad: { int: '', frac: '', inFrac: false, fresh: false },
        allowPartial: false,
        receivableCount: 1,
        receivableFirstDue: defaultDueDateIso(30),
        receivableCustomDates: {},
        activeResult: 0,
        submitting: false,
        errorMsg: '',
        lastSale: null,
        pixModal: null,
        mobileCartOpen: false,
        online: navigator.onLine,
        offlineQueue: [],
        syncing: false,
        cameraOpen: false,
        cameraSupported:
            'BarcodeDetector' in window && !!(navigator.mediaDevices && navigator.mediaDevices.getUserMedia),
        cameraStream: null,
        hidBuffer: '',
        hidTimer: null,

        init() {
            this.loadQueue();
            registerConnectivityListeners(this);
            registerTerminalShortcuts(this);
            cacheCatalog(this.products);
            this.$nextTick(() => window.measureFixedBars?.());
        },

        get filteredProducts() {
            return filterProducts(this.products, this.search, this.selectedCategory);
        },

        /* Resultados ao vivo da busca: lista suspensa navegável por setas. */
        get searchResults() {
            return this.filteredProducts.slice(0, 8);
        },

        /* Favoritos: mais vendidos quando existem; senão os 6 primeiros do catálogo. */
        get favorites() {
            const tops = this.products.filter((product) => product.top_seller);
            const list = tops.length > 0 ? tops : this.products;
            return list.slice(0, FAVORITES_LIMIT);
        },

        get itemCount() {
            return countCartItems(this.cart);
        },

        get subtotalCents() {
            return calculateSubtotalCents(this.cart);
        },

        get discountCents() {
            return calculateDiscountCents(this.subtotalCents, this.discountInput, this.discountMode);
        },

        get totalCents() {
            return calculateTotalCents(this.subtotalCents, this.discountCents);
        },

        get paidCents() {
            return calculatePaidCents(buildSalePayments(this.payRows, this.receivedCents));
        },

        get remainingCents() {
            return calculateRemainingCents(this.totalCents, this.paidCents);
        },

        get receivedCents() {
            return padToCents(this.cashPad);
        },

        get cashRow() {
            return this.payRows.find((row) => row.method === 'cash') ?? null;
        },

        get changeCents() {
            // Troco = recebido − valor da linha de dinheiro (nunca redistribui).
            if (this.remainingCents > 0) return 0;
            return calculateCashChangeCents(this.cashRow, this.receivedCents);
        },

        get receivablePlan() {
            if (!this.allowPartial || this.remainingCents <= 0) return [];
            return buildInstallmentSchedule(this.remainingCents, this.receivableCount, this.receivableFirstDue).map((item) => ({
                ...item,
                due_date: this.receivableCustomDates[item.number] || item.due_date,
            }));
        },

        get canConfirmSale() {
            if (this.submitting || this.totalCents <= 0) return false;
            if (this.remainingCents === 0) return true;
            return this.allowPartial;
        },

        formatCreditHint(amountCents, installments) {
            return formatCreditInstallmentHint(amountCents, installments);
        },

        formatIsoDate(iso) {
            return formatIsoDateBr(iso);
        },

        ...cartActions,
        ...paymentActions,
        ...checkoutActions,
        ...offlineActions,
        ...cameraActions,
    };
}
