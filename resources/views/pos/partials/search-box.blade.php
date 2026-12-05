{{-- Busca digitada, leitura por câmera e atalho F2 --}}
<div class="flex gap-2.5">
    <div class="relative flex-1">
        <label for="pos_search" class="sr-only">Pesquisar produto ou bipar código de barras</label>
        <svg class="pointer-events-none absolute top-1/2 left-4 h-4 w-4 -translate-y-1/2 text-muted-foreground" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
        <input
            id="pos_search"
            x-ref="searchInput"
            x-model="search"
            @keydown.enter.prevent="handleSearchEnter()"
            type="search"
            placeholder="Buscar ou bipar código de barras"
            class="h-12 w-full rounded-[12px] border border-input bg-card pl-11 pr-4 text-sm shadow-soft sm:pr-14"
        >
        <kbd class="pointer-events-none absolute hidden sm:block top-1/2 right-3 -translate-y-1/2 rounded-[4px] bg-muted px-2 py-0.5 font-mono text-[11px] font-medium text-muted-foreground">F2</kbd>
    </div>
    <button type="button" @click="startCamera()" aria-label="Scanner: ler código de barras com a câmera" class="inline-flex h-12 w-12 shrink-0 items-center justify-center gap-2 rounded-[12px] border border-input bg-card text-sm font-semibold shadow-soft hover:bg-muted sm:w-auto sm:px-4">
        <svg class="h-4 w-4 text-primary-text" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7V5a2 2 0 0 1 2-2h2"/><path d="M17 3h2a2 2 0 0 1 2 2v2"/><path d="M21 17v2a2 2 0 0 1-2 2h-2"/><path d="M7 21H5a2 2 0 0 1-2-2v-2"/><path d="M7 8v8"/><path d="M12 8v8"/><path d="M17 8v8"/></svg>
        <span class="hidden sm:inline">Scanner</span>
    </button>
</div>
