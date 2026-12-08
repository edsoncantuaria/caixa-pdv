/* Estoque (v4): chips de filtro com contagem ao vivo, busca instantânea na
   lista carregada, ajuste − / + na própria linha (com toast) e gaveta de
   detalhe aberta pelo clique no nome. */

export function stockBoard(config) {
    return {
        products: config.products || [],
        counts: {
            all: config.counts?.all ?? 0,
            low: config.counts?.low ?? 0,
            out: config.counts?.out ?? 0,
        },
        filter: config.initialFilter || 'all',
        query: '',
        drawer: null,
        detailId: null,
        item: { name: '', url: '', stock: 0, unit: 'un' },
        adjustType: 'in',
        busyId: null,
        adjusting: null,
        csrf: config.csrf,

        init() {
            if (config.initialQuery) this.query = config.initialQuery;
        },

        isLow(product) {
            return product.track_stock && product.stock_qty > 0 && product.stock_qty <= product.min_stock_qty;
        },

        isOut(product) {
            return product.track_stock && product.stock_qty <= 0;
        },

        matchesFilter(product) {
            if (this.filter === 'all') return true;
            if (this.filter === 'low') return this.isLow(product);
            return this.isOut(product);
        },

        matchesQuery(product) {
            const term = this.query.trim().toLowerCase();
            if (!term) return true;

            return (
                product.name.toLowerCase().includes(term) ||
                (product.variant || '').toLowerCase().includes(term) ||
                (product.sku || '').toLowerCase().includes(term) ||
                (product.barcode || '').includes(term)
            );
        },

        get visibleRows() {
            return this.products.filter(
                (product) => this.matchesFilter(product) && this.matchesQuery(product),
            );
        },

        get detailProduct() {
            return this.products.find((product) => product.id === this.detailId) ?? null;
        },

        setFilter(filter) {
            this.filter = filter;
        },

        clearFilters() {
            this.filter = 'all';
            this.query = '';
        },

        async step(product, delta) {
            if (!product.can_manage || this.busyId !== null) return;
            if (delta < 0 && product.stock_qty <= 0) return;

            const before = product.stock_qty;
            this.busyId = product.id;
            try {
                const response = await fetch(product.adjust_url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': this.csrf,
                        Accept: 'application/json',
                    },
                    body: JSON.stringify({ type: delta > 0 ? 'in' : 'out', qty: 1 }),
                });
                const data = await response.json();
                if (!response.ok || !data.ok) {
                    window.dispatchEvent(new CustomEvent('pos-toast', {
                        detail: data.message || 'Não foi possível ajustar o estoque.',
                    }));
                    return;
                }

                const after = data.stock_qty;
                product.stock_qty = after;
                product.low = data.low_stock;

                this.applyCountDelta(before, after, product);

                window.dispatchEvent(new CustomEvent('pos-toast', {
                    detail: `${product.name}: ${before} → ${after}`,
                }));
            } catch {
                window.dispatchEvent(new CustomEvent('pos-toast', {
                    detail: 'Falha de conexão ao ajustar o estoque.',
                }));
            } finally {
                this.busyId = null;
            }
        },

        applyCountDelta(before, after, product) {
            const wasLow = before > 0 && before <= product.min_stock_qty && product.track_stock;
            const isLowNow = after > 0 && after <= product.min_stock_qty && product.track_stock;
            const wasOut = before <= 0 && product.track_stock;
            const isOutNow = after <= 0 && product.track_stock;

            if (wasLow !== isLowNow) this.counts.low += isLowNow ? 1 : -1;
            if (wasOut !== isOutNow) this.counts.out += isOutNow ? 1 : -1;
        },

        openDetail(id) {
            this.detailId = id;
            this.drawer = 'detail';
        },

        openAdjust(item) {
            this.item = item;
            this.adjustType = 'in';
            this.drawer = 'adjust';
            this.$nextTick(() => this.$refs.qty && this.$refs.qty.select());
        },

        detailAdjust() {
            const product = this.detailProduct;
            if (!product) return;
            this.openAdjust({
                name: product.name,
                url: product.adjust_url,
                stock: product.stock_qty,
                unit: product.unit,
            });
        },
    };
}
