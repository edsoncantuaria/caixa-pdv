{{-- Favoritos: faixa rolável com 6 produtos (mais vendidos ou os primeiros do catálogo);
     no celular vira grade de 2 colunas --}}
<section x-show="favorites.length > 0" style="display:none" aria-labelledby="h-favs">
    <h2 id="h-favs" class="text-xs font-extrabold uppercase tracking-[0.12em] text-muted-foreground">Favoritos</h2>
    <div class="mt-2.5 grid auto-cols-[158px] grid-flow-col gap-3 overflow-x-auto pb-2.5 max-lg:auto-cols-max max-lg:grid-flow-row max-lg:grid-cols-2 max-lg:overflow-visible">
        <template x-for="product in favorites" :key="'fav-' + product.id">
            <button
                type="button"
                @click="addProduct(product)"
                :disabled="product.track_stock && product.stock_qty <= 0"
                class="flex min-h-[92px] flex-col items-start gap-1.5 rounded-[12px] border border-border bg-card p-4 text-left shadow-soft transition hover:border-accent-line hover:bg-accent active:scale-[0.985] disabled:cursor-not-allowed disabled:opacity-55 max-lg:min-h-[84px] max-lg:p-3"
            >
                <strong class="text-sm font-bold leading-snug" x-text="product.display_name"></strong>
                <span class="mt-auto text-[17px] font-extrabold tabular-nums tracking-tight" x-text="window.formatBrl(product.price_cents)"></span>
            </button>
        </template>
    </div>
</section>
