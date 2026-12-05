{{-- Catálogo filtrado e estado vazio --}}
<template x-if="filteredProducts.length === 0">
    <div class="rounded-[12px] border border-border bg-card p-10 text-center">
        <div class="text-base font-bold">Nenhum produto encontrado</div>
        <p class="mt-1 text-sm text-muted-foreground">Cadastre seus itens ou limpe o filtro para começar a vender.</p>
        <a href="{{ route('products.index') }}" class="mt-4 inline-flex h-11 items-center rounded-[8px] bg-primary px-5 text-sm font-semibold text-primary-foreground">Ir para Produtos e estoque</a>
    </div>
</template>

<div class="grid grid-cols-2 gap-3 sm:grid-cols-3 2xl:grid-cols-4" x-show="filteredProducts.length > 0">
    <template x-for="product in filteredProducts" :key="product.id">
        <button
            type="button"
            @click="addProduct(product)"
            :disabled="product.track_stock && product.stock_qty <= 0"
            :class="qtyInCart(product.id) > 0 ? 'border-primary ring-1 ring-primary/30' : 'border-border hover:border-primary/60'"
            class="relative flex min-h-[108px] flex-col justify-between gap-2 rounded-[12px] border bg-card p-3.5 text-left sm:min-h-[132px] sm:gap-3 sm:p-4 shadow-soft transition active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-55"
        >
            <span
                x-show="qtyInCart(product.id) > 0"
                class="absolute top-3 right-3 flex h-6 min-w-6 items-center justify-center rounded-full bg-primary px-1.5 text-sm font-semibold text-primary-foreground"
                x-text="qtyInCart(product.id) + '×'"
                style="display:none"
            ></span>
            <span class="block pr-9">
                <span class="block truncate text-xs text-muted-foreground" x-text="product.variant || product.sku || ''"></span>
                <span class="mt-0.5 line-clamp-2 block text-[15px] font-semibold leading-snug text-foreground" x-text="product.name"></span>
            </span>
            <span class="flex flex-wrap items-center justify-between gap-x-2 gap-y-1">
                <span class="text-lg font-bold tabular-nums tracking-tight text-foreground sm:text-xl" x-text="window.formatBrl(product.price_cents)"></span>
                <span x-show="product.track_stock && product.stock_qty <= 0" class="rounded-[999px] bg-destructive px-2 py-0.5 text-[11px] font-semibold text-white" style="display:none">Sem estoque</span>
                <span x-show="product.track_stock && product.stock_qty > 0 && product.low_stock" class="rounded-[999px] bg-warning/15 px-2 py-0.5 text-[11px] font-semibold text-warning" x-text="'Restam ' + product.stock_qty + ' un'" style="display:none"></span>
            </span>
        </button>
    </template>
</div>
