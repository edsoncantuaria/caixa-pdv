{{-- Busca grande com resultados AO VIVO: lista suspensa navegável por setas;
     Enter bipa o 1º resultado e limpa o campo. Leitura por câmera e atalho F2. --}}
<div class="relative" role="search">
    <label for="pos_search" class="sr-only">Pesquisar produto ou bipar código de barras</label>
    <div class="flex min-h-[60px] items-center gap-3 rounded-[12px] border border-border bg-card px-4 shadow-soft transition focus-within:border-accent-line focus-within:shadow-[0_0_0_3px_rgb(138_90_0_/_0.10)]">
        <svg class="h-[18px] w-[18px] shrink-0 text-muted-foreground" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.35-4.35"/></svg>
        <input
            id="pos_search"
            x-ref="searchInput"
            x-model="search"
            type="search"
            placeholder="Buscar ou bipar · Enter adiciona o 1º resultado"
            autocomplete="off"
            aria-label="Buscar ou bipar código de barras"
            class="h-[60px] min-w-0 flex-1 border-0 bg-transparent text-[16.5px] font-semibold placeholder:font-medium placeholder:text-muted-foreground focus:outline-none"
            @input="activeResult = 0"
            @keydown.arrow-down.prevent="search ? moveActiveResult(1) : null"
            @keydown.arrow-up.prevent="search ? moveActiveResult(-1) : null"
            @keydown.enter.prevent="search ? pickActiveResult() : null"
            @keydown.escape.prevent="search = ''; activeResult = 0"
        >
        <button type="button" @click="startCamera()" aria-label="Scanner: ler código de barras com a câmera" class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-[10px] border border-border bg-background text-muted-foreground hover:bg-muted hover:text-foreground sm:w-auto sm:gap-2 sm:px-3.5 sm:text-sm sm:font-semibold">
            <svg class="h-4 w-4 text-primary-text" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7V5a2 2 0 0 1 2-2h2"/><path d="M17 3h2a2 2 0 0 1 2 2v2"/><path d="M21 17v2a2 2 0 0 1-2 2h-2"/><path d="M7 21H5a2 2 0 0 1-2-2v-2"/><path d="M7 8v8"/><path d="M12 8v8"/><path d="M17 8v8"/></svg>
            <span class="hidden sm:inline">Scanner</span>
        </button>
        <kbd class="hidden rounded-[6px] bg-muted px-2 py-0.5 font-mono text-[11px] font-bold text-muted-foreground sm:block">F2</kbd>
    </div>

    {{-- Resultados ao vivo, suspensos; navegáveis por teclado --}}
    <div
        x-show="search.trim() !== ''"
        x-cloak
        class="absolute inset-x-0 top-[calc(100%+8px)] z-30 max-h-[332px] overflow-y-auto rounded-[12px] border border-border bg-card p-1.5 shadow-float"
        role="listbox"
        aria-label="Resultados da busca"
    >
        <template x-if="searchResults.length === 0">
            <div class="p-4 text-sm text-muted-foreground">
                Nada encontrado para <strong class="text-foreground" x-text="'“' + search.trim() + '”'"></strong>.
                <button type="button" @click="search = ''; activeResult = 0; $refs.searchInput.focus()" class="mt-2 inline-flex h-12 rounded-[10px] bg-muted px-4 text-sm font-bold hover:bg-secondary">Limpar busca</button>
            </div>
        </template>
        <template x-for="(product, index) in searchResults" :key="product.id">
            <button
                type="button"
                role="option"
                :aria-selected="String(index === activeResult)"
                @click="pickActiveResult()"
                @mouseenter="activeResult = index"
                class="flex min-h-[52px] w-full items-center gap-2.5 rounded-[10px] px-3 text-left transition-colors"
                :class="index === activeResult ? 'bg-accent' : 'hover:bg-accent'"
            >
                <span class="min-w-0">
                    <span class="block truncate text-sm font-bold" x-text="product.display_name"></span>
                    <span class="block font-mono text-xs text-muted-foreground" x-text="(product.sku || product.barcode || '') + (product.track_stock ? ' · ' + product.stock_qty + ' un' : '')"></span>
                </span>
                <span class="ml-auto whitespace-nowrap text-[15px] font-extrabold tabular-nums" x-text="window.formatBrl(product.price_cents)"></span>
            </button>
        </template>
        <template x-if="filteredProducts.length > searchResults.length">
            <p class="px-3.5 py-2 text-xs text-muted-foreground" x-text="'… e mais ' + (filteredProducts.length - searchResults.length) + '. Refine a busca.'"></p>
        </template>
    </div>
</div>
