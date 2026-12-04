@extends('layouts.app')

@section('title', 'Estoque · Point Of Sale')

@section('content')
@php use App\Domain\Support\Money; @endphp
<div
    x-data="{
        drawer: null,
        item: { name: '', url: '', stock: 0, unit: 'un' },
        adjustType: 'in',
        openAdjust(i) { this.item = i; this.adjustType = 'in'; this.drawer = 'adjust'; this.$nextTick(() => this.$refs.qty && this.$refs.qty.select()); },
    }"
    @keydown.escape.window="drawer = null"
    class="space-y-5"
>
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">Estoque</h1>
            <p class="mt-1 text-sm text-muted-foreground">
                {{ $products->total() }} {{ $products->total() === 1 ? 'produto' : 'produtos' }}@if($lowCount > 0) · <span class="font-semibold text-warning">{{ $lowCount }} com estoque baixo</span>@endif
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('products.export') }}" class="inline-flex h-10 items-center rounded-[8px] border border-input bg-card px-4 text-sm font-semibold hover:bg-muted">Exportar CSV</a>
            @if($canManage)
                <a href="{{ route('nfe.create') }}" class="inline-flex h-10 items-center rounded-[8px] border border-input bg-card px-4 text-sm font-semibold hover:bg-muted">Entrada por NF-e</a>
                <button type="button" @click="drawer = 'import'" class="inline-flex h-10 items-center rounded-[8px] border border-input bg-card px-4 text-sm font-semibold hover:bg-muted">Importar CSV</button>
                <button type="button" @click="drawer = 'new'" class="inline-flex h-10 items-center rounded-[8px] bg-primary px-4 text-sm font-semibold text-primary-foreground transition-[filter] hover:brightness-95">Novo produto</button>
            @endif
        </div>
    </div>

    <form method="GET" class="flex flex-wrap items-center gap-2">
        <input name="q" value="{{ $search }}" placeholder="Buscar nome, variação, SKU ou código de barras" aria-label="Buscar produtos" class="h-11 min-w-[220px] flex-1 rounded-[8px] border border-input bg-card px-3.5 text-sm">
        <label class="inline-flex h-11 cursor-pointer items-center gap-2 rounded-[999px] border px-4 text-sm font-semibold {{ $onlyLow ? 'border-foreground bg-foreground text-background' : 'border-border bg-card' }}">
            <input type="checkbox" name="baixo" value="1" class="sr-only" @checked($onlyLow) onchange="this.form.submit()">
            Estoque baixo
        </label>
        <button type="submit" class="h-11 rounded-[8px] border border-input bg-card px-5 text-sm font-semibold hover:bg-muted">Buscar</button>
    </form>

    <section class="overflow-hidden rounded-[12px] border border-border bg-card shadow-soft">
        @if($products->isEmpty())
            <div class="px-6 py-14 text-center">
                <div class="text-base font-bold">{{ $search || $onlyLow ? 'Nada encontrado' : 'Nenhum produto cadastrado' }}</div>
                <p class="mt-1 text-sm text-muted-foreground">
                    {{ $search || $onlyLow ? 'Tente outro termo ou tire o filtro de estoque baixo.' : 'Cadastre o primeiro produto ou importe uma planilha CSV.' }}
                </p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-border bg-muted/50 text-xs text-muted-foreground">
                            <th class="px-3 py-3 font-semibold sm:px-5">Produto</th>
                            <th class="hidden px-3 py-3 font-semibold md:table-cell">Código</th>
                            <th class="px-3 py-3 text-right font-semibold">Preço</th>
                            <th class="px-3 py-3 font-semibold">Estoque</th>
                            @if($canManage)<th class="px-5 py-3"><span class="sr-only">Ações</span></th>@endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @foreach($products as $product)
                            @php
                                $low = $product->isLowStock();
                                $adjust = ['name' => $product->displayName(), 'url' => route('products.adjust', $product), 'stock' => $product->stock_qty, 'unit' => $product->unit];
                                $pct = $product->min_stock_qty > 0 ? min(100, (int) round($product->stock_qty / ($product->min_stock_qty * 3) * 100)) : 100;
                            @endphp
                            <tr>
                                <td class="px-3 py-3.5 sm:px-5">
                                    <div class="font-semibold">{{ $product->name }}@if($product->variant) <span class="font-normal text-muted-foreground">· {{ $product->variant }}</span>@endif</div>
                                    @if($product->category)<div class="text-xs text-muted-foreground">{{ $product->category->name }}</div>@endif
                                </td>
                                <td class="hidden px-3 py-3.5 font-mono text-xs text-muted-foreground md:table-cell">
                                    {{ $product->sku ?: '—' }}@if($product->barcode)<div>{{ $product->barcode }}</div>@endif
                                </td>
                                <td class="px-3 py-3.5 text-right font-semibold tabular-nums">{{ Money::format($product->price_cents) }}</td>
                                <td class="px-3 py-3.5">
                                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                                        <div class="hidden w-24 shrink-0 sm:block">
                                            <div class="h-1.5 overflow-hidden rounded-full bg-muted" role="img" aria-label="Nível de estoque">
                                                <div class="h-full rounded-full {{ $low ? 'bg-warning' : 'bg-success' }}" style="width: {{ max(4, $pct) }}%"></div>
                                            </div>
                                        </div>
                                        <div class="tabular-nums">
                                            <span class="font-semibold">{{ $product->stock_qty }}</span> <span class="text-xs text-muted-foreground">{{ $product->unit }}<span class="hidden sm:inline"> · mín. {{ $product->min_stock_qty }}</span></span>
                                        </div>
                                        @if($low)<span class="rounded-[999px] bg-warning/15 px-2 py-0.5 text-xs font-semibold text-warning">Baixo</span>@endif
                                    </div>
                                </td>
                                @if($canManage)
                                    <td class="px-3 py-3.5 text-right sm:px-5">
                                        <button type="button" @click="openAdjust({{ \Illuminate\Support\Js::from($adjust) }})" class="h-9 rounded-[8px] border border-input px-3.5 text-sm font-semibold hover:bg-muted">Ajustar</button>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($products->hasPages())<div class="border-t border-border px-5 py-3">{{ $products->links() }}</div>@endif
        @endif
    </section>

    @if($canManage)
    {{-- Painéis laterais (drawer) --}}
    <div x-show="drawer" x-transition.opacity style="display:none" class="fixed inset-0 z-50 flex justify-end bg-foreground/40" @click.self="drawer = null">
        <aside class="flex h-full w-full max-w-md flex-col overflow-y-auto border-l border-border bg-card p-6 shadow-float" role="dialog" aria-modal="true">
            <div class="flex items-start justify-between gap-4">
                <h2 class="text-lg font-bold tracking-tight" x-text="drawer === 'adjust' ? 'Ajustar estoque' : (drawer === 'new' ? 'Novo produto' : 'Importar por CSV')"></h2>
                <button type="button" @click="drawer = null" class="rounded-[8px] px-2.5 py-1 text-sm font-semibold text-muted-foreground hover:bg-muted">Fechar</button>
            </div>

            {{-- Ajuste --}}
            <form x-show="drawer === 'adjust'" style="display:none" method="POST" :action="item.url" class="mt-5 space-y-5">
                @csrf
                <div class="rounded-[8px] bg-muted/60 px-4 py-3 text-sm">
                    <div class="font-semibold" x-text="item.name"></div>
                    <div class="text-muted-foreground">Em estoque agora: <strong class="text-foreground tabular-nums" x-text="item.stock + ' ' + item.unit"></strong></div>
                </div>
                <fieldset>
                    <legend class="text-sm font-semibold">Tipo de ajuste</legend>
                    <div class="mt-2 grid grid-cols-3 gap-2">
                        <template x-for="t in [{v:'in',l:'Entrada'},{v:'out',l:'Saída'},{v:'inventory',l:'Inventário'}]" :key="t.v">
                            <label class="flex h-11 cursor-pointer items-center justify-center rounded-[8px] border text-sm font-semibold" :class="adjustType === t.v ? 'border-foreground bg-foreground text-background' : 'border-border bg-card'">
                                <input type="radio" name="type" :value="t.v" x-model="adjustType" class="sr-only">
                                <span x-text="t.l"></span>
                            </label>
                        </template>
                    </div>
                    <p class="mt-2 text-xs text-muted-foreground" x-text="adjustType === 'in' ? 'Soma a quantidade ao estoque.' : (adjustType === 'out' ? 'Subtrai a quantidade do estoque.' : 'Define o estoque exatamente neste valor.')"></p>
                </fieldset>
                <div>
                    <label for="adj_qty" class="block text-sm font-semibold">Quantidade</label>
                    <input id="adj_qty" x-ref="qty" name="qty" type="number" min="0" value="1" required class="mt-1.5 h-12 w-full rounded-[8px] border border-input bg-background px-3.5 text-lg font-semibold tabular-nums">
                </div>
                <button type="submit" class="h-12 w-full rounded-[8px] bg-primary text-base font-semibold text-primary-foreground transition-[filter] hover:brightness-95">Registrar ajuste</button>
            </form>

            {{-- Novo produto --}}
            <form x-show="drawer === 'new'" style="display:none" method="POST" action="{{ route('products.store') }}" class="mt-5 space-y-4">
                @csrf
                <div>
                    <label for="p_name" class="block text-sm font-semibold">Nome</label>
                    <input id="p_name" name="name" required class="mt-1.5 h-11 w-full rounded-[8px] border border-input bg-background px-3.5 text-sm">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="p_var" class="block text-sm font-semibold">Variação</label>
                        <input id="p_var" name="variant" placeholder="300 ml, G" class="mt-1.5 h-11 w-full rounded-[8px] border border-input bg-background px-3.5 text-sm">
                    </div>
                    <div>
                        <label for="p_cat" class="block text-sm font-semibold">Categoria</label>
                        <input id="p_cat" name="category_name" placeholder="Bebidas" class="mt-1.5 h-11 w-full rounded-[8px] border border-input bg-background px-3.5 text-sm">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="p_price" class="block text-sm font-semibold">Preço (R$)</label>
                        <input id="p_price" name="price" required placeholder="12,90" inputmode="decimal" class="mt-1.5 h-11 w-full rounded-[8px] border border-input bg-background px-3.5 text-sm font-semibold">
                    </div>
                    <div>
                        <label for="p_barcode" class="block text-sm font-semibold">Código de barras</label>
                        <input id="p_barcode" name="barcode" placeholder="EAN ou SKU" class="mt-1.5 h-11 w-full rounded-[8px] border border-input bg-background px-3.5 font-mono text-sm">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="p_qty" class="block text-sm font-semibold">Estoque inicial</label>
                        <input id="p_qty" name="stock_qty" type="number" min="0" value="10" required class="mt-1.5 h-11 w-full rounded-[8px] border border-input bg-background px-3.5 text-sm font-semibold">
                    </div>
                    <div>
                        <label for="p_min" class="block text-sm font-semibold">Estoque mínimo</label>
                        <input id="p_min" name="min_stock_qty" type="number" min="0" value="3" required class="mt-1.5 h-11 w-full rounded-[8px] border border-input bg-background px-3.5 text-sm font-semibold">
                    </div>
                </div>
                <button type="submit" class="h-12 w-full rounded-[8px] bg-primary text-base font-semibold text-primary-foreground transition-[filter] hover:brightness-95">Salvar produto</button>
            </form>

            {{-- Importação --}}
            <form x-show="drawer === 'import'" style="display:none" method="POST" action="{{ route('products.import') }}" enctype="multipart/form-data" class="mt-5 space-y-4">
                @csrf
                <p class="text-sm text-muted-foreground">Envie uma planilha CSV separada por ponto e vírgula, com estas colunas:</p>
                <code class="block rounded-[8px] bg-muted/60 px-3 py-2.5 font-mono text-xs">Nome;Preco;Estoque;Minimo;CodigoBarras;Categoria</code>
                <div>
                    <label for="csv_file" class="block text-sm font-semibold">Arquivo CSV</label>
                    <input id="csv_file" type="file" name="csv_file" accept=".csv,.txt" required class="mt-1.5 block w-full text-sm file:mr-3 file:h-10 file:rounded-[8px] file:border file:border-input file:bg-card file:px-4 file:text-sm file:font-semibold">
                </div>
                <button type="submit" class="h-12 w-full rounded-[8px] bg-primary text-base font-semibold text-primary-foreground transition-[filter] hover:brightness-95">Importar planilha</button>
            </form>
        </aside>
    </div>
    @endif
</div>
@endsection
