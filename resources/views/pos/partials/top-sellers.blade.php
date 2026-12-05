{{-- Mais vendidos dos últimos 30 dias, apenas sem busca e sem filtro --}}
<section x-show="!search && selectedCategory === 'all' && products.some((p) => p.top_seller)" style="display:none" aria-label="Mais vendidos">
    <h2 class="mb-2 text-xs font-semibold text-muted-foreground">Mais vendidos nos últimos 30 dias</h2>
    <div class="-mx-4 flex snap-x scroll-px-4 gap-3 overflow-x-auto px-4 pb-1 sm:mx-0 sm:grid sm:grid-cols-3 sm:overflow-visible sm:px-0">
        <template x-for="product in products.filter((p) => p.top_seller)" :key="'top-' + product.id">
            <button type="button" @click="addProduct(product)" class="group flex min-w-[250px] snap-start items-center justify-between gap-3 rounded-[12px] border border-border bg-card px-4 py-3 text-left shadow-soft sm:min-w-0 transition hover:border-primary/60 active:scale-[0.99]">
                <span class="min-w-0">
                    <span class="block truncate text-sm font-semibold" x-text="product.name"></span>
                    <span class="block text-lg font-bold tabular-nums" x-text="window.formatBrl(product.price_cents)"></span>
                </span>
                <span class="rounded-[8px] bg-secondary px-2.5 py-1.5 text-xs font-semibold text-foreground group-hover:bg-primary group-hover:text-primary-foreground">Adicionar</span>
            </button>
        </template>
    </div>
</section>
