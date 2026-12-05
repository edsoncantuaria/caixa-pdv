import {
    calculateChangeCents,
    calculateDiscountCents,
    calculatePaidCents,
    calculateRemainingCents,
    calculateSubtotalCents,
    calculateTotalCents,
    countCartItems,
    quickBillOptions,
} from '../lib/money';
import { filterProducts } from './catalog';
import { cartActions } from './cart';
import { cameraActions } from './camera';
import { checkoutActions } from './checkout';
import { offlineActions } from './offline';
import { paymentActions } from './payments';
import { cacheCatalog, registerConnectivityListeners, registerTerminalShortcuts } from './shortcuts';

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
        payments: [],
        activeMethod: 'pix',
        paymentInput: '',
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
        },

        get filteredProducts() {
            return filterProducts(this.products, this.search, this.selectedCategory);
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
            return calculatePaidCents(this.payments);
        },

        get remainingCents() {
            return calculateRemainingCents(this.totalCents, this.paidCents);
        },

        get changeCents() {
            return calculateChangeCents(this.totalCents, this.paidCents);
        },

        get quickBills() {
            return quickBillOptions(this.remainingCents, this.totalCents);
        },

        ...cartActions,
        ...paymentActions,
        ...checkoutActions,
        ...offlineActions,
        ...cameraActions,
    };
}
