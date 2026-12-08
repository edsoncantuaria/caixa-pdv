{{-- Catálogo filtrado e estado vazio com "Limpar busca" --}}
<div class="grid grid-cols-2 gap-3 sm:grid-cols-3" x-show="filteredProducts.length > 0" style="display:none" aria-label="Catálogo de produtos" data-testid="product-grid">
    <template x-for="product in filteredProducts" :key="product.id">
        <button
            type="button"
            @click="addProduct(product)"
            :disabled="product.track_stock && product.stock_qty <= 0"
            :class="qtyInCart(product.id) > 0 ? 'border-accent-line bg-accent' : 'border-border hover:border-accent-line hover:bg-accent'"
            class="relative flex min-h-[128px] flex-col items-start justify-between gap-1.5 rounded-[12px] border bg-card p-4 pb-3.5 text-left shadow-soft transition active:scale-[0.985] disabled:cursor-not-allowed disabled:opacity-55 max-sm:min-h-[112px] max-sm:p-3"
        >
            <span
                x-show="qtyInCart(product.id) > 0"
                class="badge-in absolute top-3 right-3 flex h-[26px] min-w-[26px] items-center justify-center rounded-full bg-primary px-2 text-[12.5px] font-extrabold text-primary-foreground"
                x-text="qtyInCart(product.id) + '×'"
                style="display:none"
            ></span>
            <span class="block pr-9">
                <span class="block truncate font-mono text-[10.5px] text-muted-foreground max-sm:hidden" x-text="product.variant ? product.variant + ' · ' + (product.sku || '') : (product.sku || '')"></span>
                <span class="mt-0.5 line-clamp-2 block text-[15px] font-bold leading-snug tracking-tight text-foreground max-sm:text-[13.5px]" x-text="product.display_name"></span>
            </span>
            <span class="mt-auto flex w-full flex-wrap items-center justify-between gap-x-2 gap-y-1">
                <span class="text-[19px] font-extrabold tabular-nums tracking-tight text-foreground max-sm:text-[17px]" x-text="window.formatBrl(product.price_cents)"></span>
                <span x-show="product.track_stock && product.stock_qty <= 0" class="text-xs font-semibold text-muted-foreground" style="display:none">Sem estoque</span>
                <span x-show="product.track_stock && product.stock_qty > 0 && product.low_stock" class="text-xs font-bold text-warning" x-text="'Restam ' + product.stock_qty + ' un'" style="display:none"></span>
                <span x-show="product.track_stock && !(product.stock_qty <= 0) && !product.low_stock" class="text-xs font-semibold text-muted-foreground" x-text="product.stock_qty + ' un'" style="display:none"></span>
            </span>
        </button>
    </template>
</div>

<template x-if="filteredProducts.length === 0">
    <div class="rounded-[16px] border border-border bg-card p-10 text-center shadow-soft">
        <div class="text-[15px] font-bold">Nada encontrado para <span class="text-primary-text" x-text="'“' + search.trim() + '”'"></span>.</div>
        <p class="mt-1 text-sm text-muted-foreground">Ajuste a busca ou a categoria para começar a vender.</p>
        <button type="button" @click="search = ''; selectedCategory = 'all'; activeResult = 0; $refs.searchInput.focus()" class="mt-3 inline-flex h-12 rounded-[10px] bg-muted px-[18px] text-sm font-bold hover:bg-secondary">Limpar busca</button>
    </div>
</template>
