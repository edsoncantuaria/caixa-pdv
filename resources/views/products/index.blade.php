@extends('layouts.app')

@section('title', 'Estoque · Point Of Sale')

@section('content')
@php use App\Domain\Support\Money; @endphp
@php
    $board = $products->getCollection()->map(fn ($product) => [
        'id' => $product->id,
        'name' => $product->name,
        'variant' => $product->variant,
        'category' => $product->category?->name,
        'sku' => $product->sku,
        'barcode' => $product->barcode,
        'price_cents' => (int) $product->price_cents,
        'cost_cents' => $product->cost_cents !== null ? (int) $product->cost_cents : null,
        'stock_qty' => (int) $product->stock_qty,
        'min_stock_qty' => (int) $product->min_stock_qty,
        'unit' => $product->unit,
        'track_stock' => (bool) $product->track_stock,
        'low' => (bool) $product->isLowStock(),
        'adjust_url' => route('products.adjust', $product),
        'can_manage' => $canManage,
    ])->values();
@endphp
<div
    x-data="stockBoard({
        products: @js($board),
        counts: { all: @js($totalCount), low: @js($lowCount), out: @js($outCount) },
        initialFilter: @js($onlyLow ? 'low' : 'all'),
        initialQuery: @js($search),
        csrf: @js(csrf_token()),
    })"
    @keydown.escape.window="drawer = null"
    class="space-y-5"
>
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-[27px] font-extrabold tracking-tight">Estoque</h1>
            <p class="mt-1 text-sm text-muted-foreground">
                <span x-text="counts.all"></span> <span x-text="counts.all === 1 ? 'produto' : 'produtos'"></span><template x-if="counts.low > 0"><span> · <strong class="font-bold text-warning" x-text="counts.low + ' com estoque baixo'"></strong></span></template>
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('products.export') }}" class="inline-flex h-11 items-center rounded-[12px] border border-input bg-card px-4 text-sm font-bold hover:bg-muted">Exportar CSV</a>
            @if($canManage)
                <a href="{{ route('nfe.create') }}" class="inline-flex h-11 items-center rounded-[12px] border border-input bg-card px-4 text-sm font-bold hover:bg-muted">Entrada por NF-e</a>
                <button type="button" @click="drawer = 'import'" class="inline-flex h-11 items-center rounded-[12px] border border-input bg-card px-4 text-sm font-bold hover:bg-muted">Importar CSV</button>
                <button type="button" @click="drawer = 'new'" class="inline-flex h-11 items-center rounded-[12px] bg-primary px-4 text-sm font-extrabold text-primary-foreground hover:bg-primary-hover">+ Novo produto</button>
            @endif
        </div>
    </div>

    {{-- Chips de filtro com contagem ao vivo + busca --}}
    <div class="flex flex-wrap items-center gap-2.5">
        <label class="flex h-[50px] min-w-[240px] flex-1 items-center gap-2.5 rounded-[12px] border border-border bg-card px-4 shadow-soft focus-within:border-accent-line focus-within:shadow-[0_0_0_3px_rgb(138_90_0_/_0.10)]">
            <svg class="h-[17px] w-[17px] shrink-0 text-muted-foreground" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.35-4.35"/></svg>
            <input x-model="query" type="search" placeholder="Buscar produto" aria-label="Buscar produtos" class="min-w-0 flex-1 border-0 bg-transparent py-3 text-[15px] font-semibold focus:outline-none">
        </label>
        <div class="flex flex-wrap gap-2" role="group" aria-label="Filtrar produtos">
            <button type="button" @click="setFilter('all')" :aria-pressed="filter === 'all' ? 'true' : 'false'" :class="filter === 'all' ? 'bg-foreground border-foreground text-background' : 'bg-card text-muted-foreground border-border hover:bg-muted hover:text-foreground'" class="min-h-12 rounded-[999px] border px-[18px] text-[13.5px] font-bold">Todos <b class="ml-1 font-mono" x-text="counts.all"></b></button>
            <button type="button" @click="setFilter('low')" :aria-pressed="filter === 'low' ? 'true' : 'false'" :class="filter === 'low' ? 'bg-foreground border-foreground text-background' : 'bg-card text-muted-foreground border-border hover:bg-muted hover:text-foreground'" class="min-h-12 rounded-[999px] border px-[18px] text-[13.5px] font-bold">Baixos <b class="ml-1 font-mono" :class="filter === 'low' ? 'text-background/80' : 'text-warning'" x-text="counts.low"></b></button>
            <button type="button" @click="setFilter('out')" :aria-pressed="filter === 'out' ? 'true' : 'false'" :class="filter === 'out' ? 'bg-foreground border-foreground text-background' : 'bg-card text-muted-foreground border-border hover:bg-muted hover:text-foreground'" class="min-h-12 rounded-[999px] border px-[18px] text-[13.5px] font-bold">Sem estoque <b class="ml-1 font-mono" x-text="counts.out"></b></button>
        </div>
    </div>

    {{-- Lista com ajuste rápido: − / + mudam o estoque na hora, sem gaveta.
         Clique no NOME abre o detalhe (SKU, barras, custo, mínimo, ações). --}}
    <section class="overflow-hidden rounded-[16px] border border-border bg-card shadow-soft" aria-label="Produtos em estoque">
        <div x-show="visibleRows.length > 0" style="display:none">
            <template x-for="product in visibleRows" :key="product.id">
                <div class="grid grid-cols-[minmax(0,1fr)_auto_auto] items-center gap-x-3.5 gap-y-1.5 border-b border-border px-4 py-2.5 last:border-b-0 max-sm:gap-x-3 sm:grid-cols-[minmax(0,1fr)_auto_auto_auto]">
                    <button type="button" class="stock-name min-h-12 p-2.5 text-left text-[15px] font-bold tracking-tight hover:text-primary-text" @click="openDetail(product.id)">
                        <span x-text="product.name"></span>
                        <span class="mt-0.5 block font-mono text-[11px] font-normal text-muted-foreground" x-text="(product.sku || '—') + ' · ' + (product.barcode || '—')"></span>
                    </button>
                    <span class="hidden min-w-[84px] text-right font-bold tabular-nums text-muted-foreground sm:block" x-text="window.formatBrl(product.price_cents)"></span>
                    <span class="min-w-[52px] text-right text-[15px] font-extrabold tabular-nums" :class="isLow(product) ? 'text-warning' : ''" x-text="product.stock_qty"></span>
                    @if($canManage)
                        <span class="inline-flex items-center overflow-hidden rounded-[10px] bg-muted">
                            <button type="button" @click="step(product, -1)" :disabled="busyId === product.id || product.stock_qty <= 0" class="h-12 w-12 border-0 text-lg font-bold hover:bg-secondary disabled:opacity-40" x-bind:aria-label="'Baixar estoque de ' + product.name">−</button>
                            <button type="button" @click="step(product, 1)" :disabled="busyId === product.id" class="h-12 w-12 border-0 text-lg font-bold hover:bg-secondary disabled:opacity-40" x-bind:aria-label="'Subir estoque de ' + product.name">+</button>
                        </span>
                    @endif
                </div>
            </template>
        </div>
        <div x-show="visibleRows.length === 0" class="px-[22px] py-10 text-center text-[15px] text-muted-foreground" style="display:none">
            <strong class="text-foreground">Nenhum produto com esse filtro ou busca.</strong><br>
            Ajuste os chips acima ou limpe tudo.
            <br><button type="button" @click="clearFilters()" class="mt-3.5 inline-flex min-h-12 rounded-[10px] bg-muted px-5 font-bold hover:bg-secondary">Limpar filtros</button>
        </div>
        @if($products->hasPages())
            <div class="border-t border-border px-5 py-3 no-print">{{ $products->links() }}</div>
        @endif
    </section>

    <details class="rounded-[16px] border border-border bg-card px-[22px] py-1 shadow-soft">
        <summary class="cursor-pointer list-none py-3 text-sm font-bold text-muted-foreground hover:text-foreground">Mais ações</summary>
        <div class="flex flex-col gap-2.5 pb-4">
            <p class="m-0 flex flex-wrap gap-2">
                @if($canManage)
                    <button type="button" @click="drawer = 'import'" class="inline-flex h-11 items-center rounded-[12px] border border-input bg-card px-4 text-sm font-bold hover:bg-muted">Importar CSV</button>
                @endif
                <a href="{{ route('products.export') }}" class="inline-flex h-11 items-center rounded-[12px] border border-input bg-card px-4 text-sm font-bold hover:bg-muted">Exportar CSV</a>
                @if($canManage)
                    <a href="{{ route('nfe.create') }}" class="inline-flex h-11 items-center rounded-[12px] border border-input bg-card px-4 text-sm font-bold hover:bg-muted">Entrada por NF-e</a>
                @endif
            </p>
            <p class="m-0 text-[12.5px] text-muted-foreground">A entrada por NF-e importa o XML só para dar entrada no estoque — não consulta a SEFAZ nem valida assinatura. A venda baixa o estoque; cancelar a venda devolve.</p>
        </div>
    </details>

    @if($canManage)
    {{-- Painéis laterais: detalhe do produto (gaveta), ajuste, novo e importação --}}
    <div x-show="drawer" x-transition.opacity style="display:none" class="fixed inset-0 z-50 flex justify-end bg-foreground/40" @click.self="drawer = null">
        <aside class="flex h-full w-full max-w-[480px] flex-col overflow-y-auto border-l border-border bg-card shadow-float" role="dialog" aria-modal="true">
            <div class="flex items-center gap-3 border-b border-border px-[22px] py-4">
                <h2 class="mr-auto text-lg font-extrabold tracking-tight" x-text="drawer === 'adjust' ? 'Ajustar estoque' : (drawer === 'new' ? 'Novo produto' : (drawer === 'import' ? 'Importar por CSV' : (detailProduct?.name || 'Produto')))"></h2>
                <button type="button" @click="drawer = null" aria-label="Fechar detalhe" class="flex h-12 w-12 items-center justify-center rounded-full bg-muted text-[19px] text-muted-foreground hover:bg-secondary hover:text-foreground">×</button>
            </div>

            <div class="px-[22px] pt-5 pb-6">
                {{-- Detalhe: abre pelo clique no nome --}}
                <div x-show="drawer === 'detail' && detailProduct" style="display:none">
                    <template x-if="detailProduct">
                        <div>
                            <p class="text-[34px] font-extrabold leading-[1.1] tracking-tight tabular-nums"><small class="mr-1.5 text-lg font-bold text-muted-foreground">R$</small><span x-text="(detailProduct.price_cents / 100).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })"></span></p>
                            <p class="mt-0.5 text-sm text-muted-foreground" x-text="(detailProduct.variant || detailProduct.category || '—') + (detailProduct.category ? ' · ' + detailProduct.category : '')"></p>
                            <p class="mt-3.5">
                                <span x-show="isOut(detailProduct)" class="rounded-[999px] bg-destructive/10 px-2.5 py-1 text-xs font-bold text-destructive" style="display:none">Sem estoque</span>
                                <span x-show="isLow(detailProduct)" class="rounded-[999px] bg-warning/15 px-2.5 py-1 text-xs font-bold text-warning-text" style="display:none">Estoque baixo</span>
                                <span x-show="!isOut(detailProduct) && !isLow(detailProduct)" class="rounded-[999px] bg-muted px-2.5 py-1 text-xs font-bold text-muted-foreground" style="display:none">Ok</span>
                            </p>
                            <div class="mt-3.5 border-t border-border">
                                <div class="flex items-center justify-between gap-2.5 border-b border-border py-3 text-sm last:border-b-0"><span>Estoque atual</span><strong class="tabular-nums" :class="isLow(detailProduct) ? 'text-warning' : ''" x-text="detailProduct.stock_qty + ' ' + detailProduct.unit"></strong></div>
                                <div class="flex items-center justify-between gap-2.5 border-b border-border py-3 text-sm last:border-b-0"><span>Estoque mínimo</span><strong class="tabular-nums" x-text="detailProduct.min_stock_qty + ' un'"></strong></div>
                                <div class="flex items-center justify-between gap-2.5 border-b border-border py-3 text-sm last:border-b-0"><span>Custo</span><strong class="tabular-nums" x-text="detailProduct.cost_cents !== null ? window.formatBrl(detailProduct.cost_cents) : '—'"></strong></div>
                                <div class="flex items-center justify-between gap-2.5 border-b border-border py-3 text-sm last:border-b-0"><span>SKU</span><strong class="font-mono text-[13.5px]" x-text="detailProduct.sku || '—'"></strong></div>
                                <div class="flex items-center justify-between gap-2.5 border-b border-border py-3 text-sm last:border-b-0"><span>Código de barras</span><strong class="font-mono text-[13.5px]" x-text="detailProduct.barcode || '—'"></strong></div>
                            </div>
                            <p class="mt-4 flex flex-wrap gap-2">
                                <button type="button" @click="detailAdjust()" class="inline-flex h-12 items-center rounded-[12px] bg-primary px-5 text-sm font-extrabold text-primary-foreground hover:bg-primary-hover">Ajustar entrada</button>
                                <button type="button" @click="drawer = null" class="inline-flex h-12 items-center rounded-[12px] bg-muted px-5 text-sm font-bold hover:bg-secondary">Fechar</button>
                            </p>
                            <p class="mt-3.5 text-[12.5px] text-muted-foreground">A venda baixa o estoque; cancelar a venda devolve. Use − / + na lista para o ajuste de 1 unidade.</p>
                        </div>
                    </template>
                </div>

                {{-- Ajuste --}}
                <form x-show="drawer === 'adjust'" style="display:none" method="POST" :action="item.url" class="space-y-5 pt-1">
                    @csrf
                    <div class="rounded-[10px] bg-muted px-4 py-3 text-sm">
                        <div class="font-bold" x-text="item.name"></div>
                        <div class="text-muted-foreground">Em estoque agora: <strong class="tabular-nums text-foreground" x-text="item.stock + ' ' + item.unit"></strong></div>
                    </div>
                    <fieldset>
                        <legend class="text-sm font-bold">Tipo de ajuste</legend>
                        <div class="mt-2 grid grid-cols-3 gap-2">
                            <template x-for="t in [{v:'in',l:'Entrada'},{v:'out',l:'Saída'},{v:'inventory',l:'Inventário'}]" :key="t.v">
                                <label class="flex h-11 cursor-pointer items-center justify-center rounded-[10px] border text-sm font-bold" :class="adjustType === t.v ? 'border-foreground bg-foreground text-background' : 'border-border bg-card'">
                                    <input type="radio" name="type" :value="t.v" x-model="adjustType" class="sr-only">
                                    <span x-text="t.l"></span>
                                </label>
                            </template>
                        </div>
                        <p class="mt-2 text-xs text-muted-foreground" x-text="adjustType === 'in' ? 'Soma a quantidade ao estoque.' : (adjustType === 'out' ? 'Subtrai a quantidade do estoque.' : 'Define o estoque exatamente neste valor.')"></p>
                    </fieldset>
                    <div>
                        <label for="adj_qty" class="block text-sm font-bold">Quantidade</label>
                        <input id="adj_qty" x-ref="qty" name="qty" type="number" min="0" value="1" required class="mt-1.5 h-12 w-full rounded-[10px] border border-input bg-background px-3.5 font-mono text-lg font-bold tabular-nums">
                    </div>
                    <button type="submit" class="h-12 w-full rounded-[12px] bg-primary text-base font-extrabold text-primary-foreground hover:bg-primary-hover">Registrar ajuste</button>
                </form>

                {{-- Novo produto --}}
                <form x-show="drawer === 'new'" style="display:none" method="POST" action="{{ route('products.store') }}" class="space-y-4 pt-1">
                    @csrf
                    <div>
                        <label for="p_name" class="block text-sm font-bold">Nome</label>
                        <input id="p_name" name="name" required class="mt-1.5 h-11 w-full rounded-[10px] border border-input bg-background px-3.5 text-sm">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="p_var" class="block text-sm font-bold">Variação</label>
                            <input id="p_var" name="variant" placeholder="300 ml, G" class="mt-1.5 h-11 w-full rounded-[10px] border border-input bg-background px-3.5 text-sm">
                        </div>
                        <div>
                            <label for="p_cat" class="block text-sm font-bold">Categoria</label>
                            <input id="p_cat" name="category_name" placeholder="Bebidas" class="mt-1.5 h-11 w-full rounded-[10px] border border-input bg-background px-3.5 text-sm">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="p_price" class="block text-sm font-bold">Preço (R$)</label>
                            <input id="p_price" name="price" required placeholder="12,90" inputmode="decimal" class="mt-1.5 h-11 w-full rounded-[10px] border border-input bg-background px-3.5 text-sm font-bold">
                        </div>
                        <div>
                            <label for="p_barcode" class="block text-sm font-bold">Código de barras</label>
                            <input id="p_barcode" name="barcode" placeholder="EAN ou SKU" class="mt-1.5 h-11 w-full rounded-[10px] border border-input bg-background px-3.5 font-mono text-sm">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="p_qty" class="block text-sm font-bold">Estoque inicial</label>
                            <input id="p_qty" name="stock_qty" type="number" min="0" value="10" required class="mt-1.5 h-11 w-full rounded-[10px] border border-input bg-background px-3.5 text-sm font-bold">
                        </div>
                        <div>
                            <label for="p_min" class="block text-sm font-bold">Estoque mínimo</label>
                            <input id="p_min" name="min_stock_qty" type="number" min="0" value="3" required class="mt-1.5 h-11 w-full rounded-[10px] border border-input bg-background px-3.5 text-sm font-bold">
                        </div>
                    </div>
                    <button type="submit" class="h-12 w-full rounded-[12px] bg-primary text-base font-extrabold text-primary-foreground hover:bg-primary-hover">Salvar produto</button>
                </form>

                {{-- Importação --}}
                <form x-show="drawer === 'import'" style="display:none" method="POST" action="{{ route('products.import') }}" enctype="multipart/form-data" class="space-y-4 pt-1">
                    @csrf
                    <p class="text-sm text-muted-foreground">Envie uma planilha CSV separada por ponto e vírgula, com estas colunas:</p>
                    <code class="block rounded-[10px] bg-muted px-3 py-2.5 font-mono text-xs">Nome;Preco;Estoque;Minimo;CodigoBarras;Categoria</code>
                    <div>
                        <label for="csv_file" class="block text-sm font-bold">Arquivo CSV</label>
                        <input id="csv_file" type="file" name="csv_file" accept=".csv,.txt" required class="mt-1.5 block w-full text-sm file:mr-3 file:h-10 file:rounded-[10px] file:border file:border-input file:bg-card file:px-4 file:text-sm file:font-bold">
                    </div>
                    <button type="submit" class="h-12 w-full rounded-[12px] bg-primary text-base font-extrabold text-primary-foreground hover:bg-primary-hover">Importar planilha</button>
                </form>
            </div>
        </aside>
    </div>
    @endif
</div>
@endsection
