@extends('layouts.app')

@section('title', 'Produtos e estoque · Point Of Sale')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight">Produtos e estoque</h1>
            <p class="text-xs text-muted-foreground">Cadastre itens, ajuste quantidades, importe planilhas CSV e acompanhe alertas de estoque mínimo.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @if($lowCount > 0)
                <a href="{{ route('products.index', ['baixo' => 1]) }}" class="inline-flex h-10 items-center rounded-[32px] bg-warning/15 px-4 text-xs font-bold text-warning">
                    {{ $lowCount }} em estoque baixo
                </a>
            @endif
            <a href="{{ route('products.export') }}" class="inline-flex h-10 items-center rounded-[6px] border border-input bg-card px-4 text-xs font-bold hover:bg-muted">Exportar CSV</a>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-[1fr_360px]">
        {{-- Lista de produtos --}}
        <div class="space-y-4">
            <form method="GET" class="flex flex-wrap gap-2">
                <input name="q" value="{{ $search }}" placeholder="Buscar nome, variação, SKU ou código de barras..." class="h-10 flex-1 rounded-[6px] border border-input bg-card px-3 text-xs">
                <label class="inline-flex h-10 items-center gap-2 rounded-[6px] border border-input bg-card px-3 text-xs font-semibold">
                    <input type="checkbox" name="baixo" value="1" @checked($onlyLow)>
                    Só estoque baixo
                </label>
                <button type="submit" class="h-10 rounded-[6px] border border-input bg-card px-4 text-xs font-bold hover:bg-muted">Filtrar</button>
            </form>

            <section class="rounded-[24px] border border-border bg-card p-5 shadow-sm">
                @if($products->isEmpty())
                    <div class="py-8 text-center">
                        <div class="text-base font-extrabold">Nenhum produto cadastrado</div>
                        <p class="mt-1 text-sm text-muted-foreground">Cadastre seu primeiro produto ao lado ou importe uma planilha CSV.</p>
                    </div>
                @else
                    <div class="divide-y divide-border">
                        @foreach($products as $product)
                            <div class="flex flex-wrap items-center justify-between gap-3 py-3.5">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span class="font-bold">{{ $product->displayName() }}</span>
                                        @if($product->category)
                                            <span class="rounded-[32px] bg-muted px-2 py-0.5 text-[11px] font-semibold text-muted-foreground">{{ $product->category->name }}</span>
                                        @endif
                                        @if($product->isLowStock())
                                            <span class="rounded-[32px] bg-warning/15 px-2 py-0.5 text-[11px] font-bold text-warning">Estoque baixo</span>
                                        @endif
                                    </div>
                                    <div class="mt-0.5 text-xs text-muted-foreground">
                                        {{ \App\Domain\Support\Money::format($product->price_cents) }}
                                        @if($product->sku) · SKU {{ $product->sku }} @endif
                                        @if($product->barcode) · EAN {{ $product->barcode }} @endif
                                        · Estoque: <strong class="text-foreground">{{ $product->stock_qty }} {{ $product->unit }}</strong> (mín. {{ $product->min_stock_qty }})
                                    </div>
                                </div>

                                @if($canManage)
                                    <form method="POST" action="{{ route('products.adjust', $product) }}" class="flex items-center gap-1.5">
                                        @csrf
                                        <select name="type" aria-label="Tipo de ajuste para {{ $product->name }}" class="h-9 rounded-[6px] border border-input bg-background px-2 text-xs font-semibold">
                                            <option value="in">+ Entrada</option>
                                            <option value="out">− Saída</option>
                                            <option value="inventory">= Inventário</option>
                                        </select>
                                        <input name="qty" type="number" min="0" value="1" required aria-label="Quantidade" class="h-9 w-16 rounded-[6px] border border-input bg-background px-2 text-center text-xs font-bold">
                                        <button type="submit" class="h-9 rounded-[6px] border border-input bg-background px-3 text-xs font-bold hover:bg-muted">Aplicar</button>
                                    </form>
                                @endif
                            </div>
                        @endforeach
                    </div>
                    <div class="mt-4">{{ $products->links() }}</div>
                @endif
            </section>
        </div>

        {{-- Cadastro rápido + Importação CSV --}}
        @if($canManage)
        <div class="space-y-4">
            <section class="rounded-[24px] border border-border bg-card p-5 shadow-sm">
                <h2 class="text-base font-extrabold tracking-tight">Novo produto</h2>
                <form method="POST" action="{{ route('products.store') }}" class="mt-4 space-y-3">
                    @csrf
                    <div>
                        <label for="p_name" class="block text-xs font-bold">Nome</label>
                        <input id="p_name" name="name" required class="mt-1 h-10 w-full rounded-[6px] border border-input bg-background px-3 text-xs">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label for="p_var" class="block text-xs font-bold">Variação (opcional)</label>
                            <input id="p_var" name="variant" placeholder="Ex.: 300 ml, G" class="mt-1 h-10 w-full rounded-[6px] border border-input bg-background px-3 text-xs">
                        </div>
                        <div>
                            <label for="p_cat" class="block text-xs font-bold">Categoria</label>
                            <input id="p_cat" name="category_name" placeholder="Ex.: Bebidas" class="mt-1 h-10 w-full rounded-[6px] border border-input bg-background px-3 text-xs">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label for="p_price" class="block text-xs font-bold">Preço de venda (R$)</label>
                            <input id="p_price" name="price" required placeholder="12,90" class="mt-1 h-10 w-full rounded-[6px] border border-input bg-background px-3 text-xs font-bold">
                        </div>
                        <div>
                            <label for="p_barcode" class="block text-xs font-bold">Código de barras</label>
                            <input id="p_barcode" name="barcode" placeholder="EAN / SKU" class="mt-1 h-10 w-full rounded-[6px] border border-input bg-background px-3 text-xs">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label for="p_qty" class="block text-xs font-bold">Estoque inicial</label>
                            <input id="p_qty" name="stock_qty" type="number" min="0" value="10" required class="mt-1 h-10 w-full rounded-[6px] border border-input bg-background px-3 text-xs font-bold">
                        </div>
                        <div>
                            <label for="p_min" class="block text-xs font-bold">Estoque mínimo</label>
                            <input id="p_min" name="min_stock_qty" type="number" min="0" value="3" required class="mt-1 h-10 w-full rounded-[6px] border border-input bg-background px-3 text-xs font-bold">
                        </div>
                    </div>
                    <button type="submit" class="h-10 w-full rounded-[6px] bg-primary text-xs font-bold text-primary-foreground hover:brightness-95">
                        Salvar produto
                    </button>
                </form>
            </section>

            <section class="rounded-[24px] border border-border bg-card p-5 shadow-sm">
                <h2 class="text-base font-extrabold tracking-tight">Importar por CSV</h2>
                <p class="mt-1 text-xs text-muted-foreground">Colunas: <code>Nome;Preco;Estoque;Minimo;CodigoBarras;Categoria</code>.</p>
                <form method="POST" action="{{ route('products.import') }}" enctype="multipart/form-data" class="mt-3 space-y-3">
                    @csrf
                    <label for="csv_file" class="block text-xs font-bold">Arquivo CSV</label>
                    <input id="csv_file" type="file" name="csv_file" accept=".csv,.txt" required class="block w-full text-xs">
                    <button type="submit" class="h-10 w-full rounded-[6px] border border-input bg-background text-xs font-bold hover:bg-muted">
                        Importar planilha CSV
                    </button>
                </form>
            </section>
        </div>
        @endif
    </div>
</div>
@endsection
