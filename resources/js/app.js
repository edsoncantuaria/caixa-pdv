import Alpine from 'alpinejs';

window.Alpine = Alpine;

// Tema claro / escuro AMOLED
window.posTheme = {
    init() {
        const saved = localStorage.getItem('pos_theme');
        if (saved === 'dark' || (!saved && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        }
    },
    toggle() {
        const isDark = document.documentElement.classList.toggle('dark');
        localStorage.setItem('pos_theme', isDark ? 'dark' : 'light');
        window.dispatchEvent(new CustomEvent('pos-theme-changed', { detail: { dark: isDark } }));
    },
};
window.posTheme.init();

// Formatação BRL em centavos inteiros
window.formatBrl = (cents) => {
    const val = Number(cents || 0) / 100;
    return val.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
};

// Componente principal do PDV (Venda rápida + Offline + Leitor + Pagamento misto)
Alpine.data('posTerminal', (config) => ({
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
    cameraSupported: 'BarcodeDetector' in window && !!(navigator.mediaDevices && navigator.mediaDevices.getUserMedia),
    cameraStream: null,
    hidBuffer: '',
    hidTimer: null,

    init() {
        this.loadQueue();
        window.addEventListener('online', () => {
            this.online = true;
            this.syncOfflineQueue();
        });
        window.addEventListener('offline', () => {
            this.online = false;
        });

        // Atalhos de teclado de balcão + captura global de leitor USB HID
        window.addEventListener('keydown', (e) => {
            if (e.key === 'F2') {
                e.preventDefault();
                this.$refs.searchInput?.focus();
                this.$refs.searchInput?.select();
                return;
            }
            if (e.key === 'F4') {
                e.preventDefault();
                if (this.tenderOpen) {
                    this.finalizeSale();
                } else {
                    this.openTender();
                }
                return;
            }
            if (e.key === 'F6') {
                e.preventDefault();
                this.showDiscount = true;
                this.$nextTick(() => this.$refs.discountField?.focus());
                return;
            }
            if (e.key === 'Escape') {
                this.tenderOpen = false;
                this.pixModal = null;
                this.mobileCartOpen = false;
                this.stopCamera();
                return;
            }

            // Captura rápida de código de barras HID quando fora de inputs
            const tag = document.activeElement?.tagName;
            if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') return;
            if (e.key === 'Enter' && this.hidBuffer.length >= 6) {
                e.preventDefault();
                this.scanCode(this.hidBuffer);
                this.hidBuffer = '';
                return;
            }
            if (e.key.length === 1 && !e.ctrlKey && !e.metaKey && !e.altKey) {
                this.hidBuffer += e.key;
                clearTimeout(this.hidTimer);
                this.hidTimer = setTimeout(() => { this.hidBuffer = ''; }, 180);
            }
        });

        // Salva catálogo no cache local para uso offline
        try {
            localStorage.setItem('pos_catalog_cache', JSON.stringify(this.products));
        } catch { /* ignore quota */ }
    },

    get filteredProducts() {
        const q = this.search.trim().toLowerCase();
        return this.products.filter((p) => {
            if (this.selectedCategory !== 'all' && String(p.category_id) !== String(this.selectedCategory)) {
                return false;
            }
            if (!q) return true;
            return (
                p.display_name.toLowerCase().includes(q) ||
                (p.sku && p.sku.toLowerCase().includes(q)) ||
                (p.barcode && p.barcode.toLowerCase().includes(q))
            );
        });
    },

    get itemCount() {
        return this.cart.reduce((sum, i) => sum + i.qty, 0);
    },

    get subtotalCents() {
        return this.cart.reduce((sum, i) => sum + i.price_cents * i.qty, 0);
    },

    get discountCents() {
        const raw = String(this.discountInput || '').replace(',', '.').trim();
        const num = parseFloat(raw);
        if (isNaN(num) || num <= 0) return 0;
        if (this.discountMode === 'pct') {
            return Math.min(this.subtotalCents, Math.round(this.subtotalCents * (Math.min(num, 100) / 100)));
        }
        return Math.min(this.subtotalCents, Math.round(num * 100));
    },

    get totalCents() {
        return Math.max(0, this.subtotalCents - this.discountCents);
    },

    get paidCents() {
        return this.payments.reduce((sum, p) => sum + p.amount_cents, 0);
    },

    get remainingCents() {
        return Math.max(0, this.totalCents - this.paidCents);
    },

    get changeCents() {
        return Math.max(0, this.paidCents - this.totalCents);
    },

    get quickBills() {
        const rem = this.remainingCents || this.totalCents;
        if (rem <= 0) return [];
        const base = [rem];
        for (const bill of [1000, 2000, 5000, 10000, 20000]) {
            if (bill > rem && base.length < 4) base.push(bill);
        }
        return base;
    },

    addProduct(product) {
        this.errorMsg = '';
        const existing = this.cart.find((i) => i.product_id === product.id);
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
    },

    scanCode(code) {
        const clean = String(code || '').trim();
        if (!clean) return;
        const found = this.products.find((p) => p.barcode === clean || p.sku === clean);
        if (found) {
            this.addProduct(found);
            this.search = '';
        } else {
            this.errorMsg = `Código "${clean}" não encontrado no catálogo.`;
        }
    },

    handleSearchEnter() {
        const exact = this.products.find((p) => p.barcode === this.search.trim() || p.sku === this.search.trim());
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

    incQty(idx) {
        this.cart[idx].qty += 1;
    },

    decQty(idx) {
        if (this.cart[idx].qty <= 1) {
            this.cart.splice(idx, 1);
        } else {
            this.cart[idx].qty -= 1;
        }
    },

    qtyInCart(productId) {
        const found = this.cart.find((i) => i.product_id === productId);
        return found ? found.qty : 0;
    },

    removeCartItem(idx) {
        this.cart.splice(idx, 1);
    },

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
        if (key === 'back') {
            this.paymentInput = String(this.paymentInput || '').slice(0, -1);
            return;
        }
        const digits = String(this.paymentInput || '').replace(/\D/g, '') + key;
        const cents = parseInt(digits || '0', 10);
        this.paymentInput = (cents / 100).toFixed(2).replace('.', ',');
    },

    async askClear() {
        const ok = await window.posConfirm({
            title: 'Limpar a sacola?',
            text: 'Os itens adicionados serão removidos. Nenhuma venda é registrada.',
            confirmLabel: 'Limpar sacola',
            tone: 'danger',
        });
        if (ok) this.clearCart();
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

    addPayment(centsOverride = null) {
        this.errorMsg = '';
        let amount = centsOverride;
        if (amount === null) {
            const raw = String(this.paymentInput || '').replace(',', '.').trim();
            amount = raw ? Math.round(parseFloat(raw) * 100) : this.remainingCents;
        }
        if (!amount || isNaN(amount) || amount <= 0) return;

        this.payments.push({
            method: this.activeMethod,
            amount_cents: amount,
        });
        this.paymentInput = '';
    },

    removePayment(idx) {
        this.payments.splice(idx, 1);
    },

    methodLabel(method) {
        return { cash: 'Dinheiro', pix: 'Pix', debit: 'Débito', credit: 'Crédito', voucher: 'Vale', other: 'Outro' }[method] || method;
    },

    async openPixQr() {
        const amount = this.remainingCents > 0 ? this.remainingCents : this.totalCents;
        if (amount <= 0) return;
        try {
            const res = await fetch(this.pixUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrf, 'Accept': 'application/json' },
                body: JSON.stringify({ amount_cents: amount }),
            });
            const data = await res.json();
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
            const res = await fetch(this.drawerUrl, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': this.csrf, 'Accept': 'application/json' },
            });
            const data = await res.json();
            if (data.ok && 'serial' in navigator && window._posSerialWriter) {
                const bytes = Uint8Array.from(atob(data.escpos_base64), (c) => c.charCodeAt(0));
                await window._posSerialWriter.write(bytes);
            }
            window.dispatchEvent(new CustomEvent('pos-toast', { detail: 'Comando de gaveta registrado na auditoria.' }));
        } catch {
            this.errorMsg = 'Falha ao acionar gaveta.';
        }
    },

    async finalizeSale() {
        if (!this.registerOpen) {
            this.errorMsg = 'Abra o caixa antes de finalizar uma venda.';
            return;
        }
        if (this.cart.length === 0 || this.submitting) return;

        // Se nenhum pagamento parcial foi adicionado, assume pagamento integral na forma selecionada
        const finalPayments = this.payments.length > 0
            ? [...this.payments]
            : [{ method: this.activeMethod, amount_cents: this.totalCents }];

        const paid = finalPayments.reduce((s, p) => s + p.amount_cents, 0);
        if (paid < this.totalCents) {
            this.errorMsg = `Falta pagar ${window.formatBrl(this.totalCents - paid)}.`;
            return;
        }

        const payload = {
            client_uuid: (crypto.randomUUID ? crypto.randomUUID() : `pos-${Date.now()}-${Math.random().toString(16).slice(2)}`),
            discount_cents: this.discountCents,
            customer_name: this.customerName.trim() || null,
            items: this.cart.map((i) => ({ product_id: i.product_id, qty: i.qty, unit_price_cents: i.price_cents })),
            payments: finalPayments,
            sold_at: new Date().toISOString(),
        };

        if (!this.online) {
            this.enqueueOffline(payload);
            this.clearCart();
            this.mobileCartOpen = false;
            window.dispatchEvent(new CustomEvent('pos-toast', { detail: 'Venda salva offline. Será sincronizada ao reconectar.' }));
            return;
        }

        this.submitting = true;
        this.errorMsg = '';
        try {
            const res = await fetch(this.checkoutUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrf, 'Accept': 'application/json' },
                body: JSON.stringify(payload),
            });
            const data = await res.json();
            if (!res.ok || !data.ok) {
                this.errorMsg = data.error || data.message || 'Erro ao finalizar a venda.';
                return;
            }
            // Atualiza estoque local otimisticamente
            for (const item of payload.items) {
                const p = this.products.find((pr) => pr.id === item.product_id);
                if (p && p.track_stock) {
                    p.stock_qty = Math.max(0, p.stock_qty - item.qty);
                    p.low_stock = p.stock_qty <= p.min_stock_qty;
                }
            }
            this.lastSale = data.sale;
            this.clearCart();
            this.mobileCartOpen = false;
            window.dispatchEvent(new CustomEvent('pos-toast', { detail: `Venda ${data.sale.code} concluída!` }));
        } catch {
            // Falha de rede -> fila offline
            this.enqueueOffline(payload);
            this.clearCart();
            this.mobileCartOpen = false;
            window.dispatchEvent(new CustomEvent('pos-toast', { detail: 'Sem resposta do servidor. Venda salva na fila offline.' }));
        } finally {
            this.submitting = false;
        }
    },

    loadQueue() {
        try {
            this.offlineQueue = JSON.parse(localStorage.getItem('pos_offline_queue') || '[]');
        } catch {
            this.offlineQueue = [];
        }
    },

    enqueueOffline(payload) {
        this.offlineQueue.push(payload);
        localStorage.setItem('pos_offline_queue', JSON.stringify(this.offlineQueue));
    },

    async syncOfflineQueue() {
        if (this.offlineQueue.length === 0 || this.syncing || !this.online) return;
        this.syncing = true;
        try {
            const res = await fetch(this.syncUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrf, 'Accept': 'application/json' },
                body: JSON.stringify({ sales: this.offlineQueue }),
            });
            const data = await res.json();
            if (res.ok && data.ok) {
                const syncedIds = new Set(data.results.filter((r) => r.status === 'synced').map((r) => r.client_uuid));
                this.offlineQueue = this.offlineQueue.filter((q) => !syncedIds.has(q.client_uuid));
                localStorage.setItem('pos_offline_queue', JSON.stringify(this.offlineQueue));
                if (syncedIds.size > 0) {
                    window.dispatchEvent(new CustomEvent('pos-toast', { detail: `${syncedIds.size} venda(s) offline sincronizada(s).` }));
                }
            }
        } catch { /* mantém na fila */ } finally {
            this.syncing = false;
        }
    },

    async startCamera() {
        if (!this.cameraSupported) {
            this.errorMsg = 'Este navegador não oferece leitura nativa por câmera. Use o leitor USB ou a busca.';
            return;
        }
        try {
            this.cameraOpen = true;
            this.cameraStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
            await this.$nextTick();
            const video = this.$refs.cameraVideo;
            video.srcObject = this.cameraStream;
            await video.play();
            const detector = new window.BarcodeDetector({ formats: ['ean_13', 'ean_8', 'code_128', 'qr_code', 'upc_a'] });
            const loop = async () => {
                if (!this.cameraOpen) return;
                try {
                    const codes = await detector.detect(video);
                    if (codes.length > 0 && codes[0].rawValue) {
                        this.scanCode(codes[0].rawValue);
                        this.stopCamera();
                        return;
                    }
                } catch { /* ignore frame */ }
                requestAnimationFrame(loop);
            };
            requestAnimationFrame(loop);
        } catch {
            this.cameraOpen = false;
            this.errorMsg = 'Permissão de câmera negada ou câmera indisponível.';
        }
    },

    stopCamera() {
        this.cameraOpen = false;
        if (this.cameraStream) {
            this.cameraStream.getTracks().forEach((t) => t.stop());
            this.cameraStream = null;
        }
    },
}));

// Fita lateral da landing: índice das seções que destaca a seção visível (navegação real, sem efeito decorativo)
Alpine.data('landingTape', () => ({
    current: '',
    init() {
        const sections = [...document.querySelectorAll('[data-tape-section]')];
        if (sections.length === 0) return;
        this.current = sections[0].id;
        let ticking = false;
        const update = () => {
            ticking = false;
            const line = window.innerHeight * 0.4;
            let active = sections[0].id;
            sections.forEach((s) => {
                if (s.getBoundingClientRect().top <= line) active = s.id;
            });
            this.current = active;
        };
        window.addEventListener('scroll', () => {
            if (!ticking) { ticking = true; requestAnimationFrame(update); }
        }, { passive: true });
        window.addEventListener('resize', update, { passive: true });
        update();
    },
}));

Alpine.data('documentField', ({ url, nameId, cityId }) => ({
    value: '',
    status: '',
    loading: false,
    digits() { return this.value.replace(/\D/g, ''); },
    isCnpj() { return this.digits().length === 14; },
    mask() {
        const d = this.digits().slice(0, 14);
        this.value = d.length <= 11
            ? d.replace(/^(\d{3})(\d{0,3})(\d{0,3})(\d{0,2}).*/, (_, a, b, c, e) => a + (b ? '.' + b : '') + (c ? '.' + c : '') + (e ? '-' + e : ''))
            : d.replace(/^(\d{2})(\d{0,3})(\d{0,3})(\d{0,4})(\d{0,2}).*/, (_, a, b, c, e, f) => a + (b ? '.' + b : '') + (c ? '.' + c : '') + (e ? '/' + e : '') + (f ? '-' + f : ''));
        this.status = '';
    },
    async lookup() {
        this.loading = true;
        this.status = '';
        try {
            const res = await fetch(url.replace('__CNPJ__', this.digits()), { headers: { Accept: 'application/json' } });
            const data = await res.json();
            if (!res.ok) { this.status = data.message || 'Não foi possível consultar o CNPJ.'; return; }
            const fill = (id, text) => { const el = document.getElementById(id); if (el && text && !el.value.trim()) el.value = text; };
            fill(nameId, data.nome_fantasia || data.razao_social);
            fill(cityId, data.municipio ? data.municipio.toLowerCase().replace(/(^|\s)\S/g, (c) => c.toUpperCase()) : '');
            const place = [data.municipio, data.uf].filter(Boolean).join('/');
            this.status = `${data.razao_social} — situação ${data.situacao.toLowerCase()}${place ? ' — ' + place : ''}`;
        } catch {
            this.status = 'Sem conexão. Preencha os dados manualmente.';
        } finally {
            this.loading = false;
        }
    },
}));

Alpine.start();

// Registra Service Worker PWA
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
    });
}

// Confirmação do sistema (substitui confirm() nativo): ver partials/confirm-dialog.blade.php
window.posConfirm = (opts) => new Promise((resolve) => {
    window.dispatchEvent(new CustomEvent('pos-confirm', { detail: { ...opts, resolve } }));
});

document.addEventListener('submit', async (e) => {
    const form = e.target;
    if (!(form instanceof HTMLFormElement) || !form.dataset.confirm || form.dataset.confirmed === '1') return;
    e.preventDefault();
    const ok = await window.posConfirm({
        title: form.dataset.confirm,
        text: form.dataset.confirmText,
        confirmLabel: form.dataset.confirmLabel,
        tone: form.dataset.confirmTone,
    });
    if (ok) {
        form.dataset.confirmed = '1';
        form.submit();
    }
});

// Revelação ao rolar (landing): respeita prefers-reduced-motion.
const initRevealOnScroll = () => {
    const items = Array.from(document.querySelectorAll('[data-reveal]'));
    if (items.length === 0) return;
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reduce) {
        items.forEach((el) => el.classList.add('is-visible'));
        return;
    }
    const io = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                io.unobserve(entry.target);
            }
        });
    }, { threshold: 0.15 });
    items.forEach((el) => io.observe(el));
};
document.addEventListener('DOMContentLoaded', initRevealOnScroll);
