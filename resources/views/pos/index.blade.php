@extends('layouts.app')

@section('title', 'Venda rápida · Point Of Sale')

@section('content')
<div
    x-data="posTerminal({
        products: @js($productsJson),
        registerOpen: @js($activeRegister !== null),
        csrf: @js(csrf_token()),
        checkoutUrl: @js(route('pos.checkout')),
        syncUrl: @js(route('pos.sync')),
        pixUrl: @js(route('pos.pix')),
        drawerUrl: @js(route('pos.drawer')),
    })"
    class="grid gap-6 xl:grid-cols-[1fr_390px]"
>
    {{-- Coluna esquerda: busca, categorias e grade de produtos --}}
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight">Venda rápida</h1>
                <p class="text-xs text-muted-foreground">
                    @if($activeRegister)
                        Turno #{{ $activeRegister->code }} · Operador: {{ auth()->user()->name }} · Fundo {{ \App\Domain\Support\Money::format($activeRegister->opening_float_cents) }}
                    @else
                        Caixa fechado — abra o turno para começar a vender.
                    @endif
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if($activeRegister)
                    <span class="rounded-[32px] bg-success/12 px-3 py-1 text-xs font-bold text-success">Caixa aberto</span>
                @else
                    <a href="{{ route('cash.index') }}" class="rounded-[32px] bg-warning/15 px-3 py-1 text-xs font-bold text-warning hover:underline">Abrir caixa agora →</a>
                @endif
                <span x-show="online" class="rounded-[32px] bg-muted px-3 py-1 text-xs font-bold text-foreground">Online</span>
                <span x-show="!online" class="rounded-[32px] bg-warning/15 px-3 py-1 text-xs font-bold text-warning" style="display:none">Offline (fila local)</span>
                <button type="button" x-show="offlineQueue.length > 0" @click="syncOfflineQueue()" class="rounded-[32px] bg-info/15 px-3 py-1 text-xs font-bold text-info" style="display:none">
                    Sincronizar (<span x-text="offlineQueue.length"></span>)
                </button>
                <button type="button" @click="kickDrawer()" class="rounded-[6px] border border-input bg-card px-3 py-1.5 text-xs font-semibold hover:bg-muted">
                    Abrir gaveta
                </button>
            </div>
        </div>

        @if(! $activeRegister)
            <div class="rounded-[24px] border border-warning/30 bg-card p-6 shadow-sm">
                <h2 class="text-base font-extrabold">O caixa está fechado</h2>
                <p class="mt-1 text-sm text-muted-foreground">Abra o caixa informando o fundo de troco inicial para registrar vendas e emitir recibos.</p>
                <form method="POST" action="{{ route('cash.open') }}" class="mt-4 flex flex-wrap items-end gap-3">
                    @csrf
                    <div>
                        <label for="quick_open_float" class="block text-xs font-bold">Fundo de troco (R$)</label>
                        <input id="quick_open_float" name="opening_float" value="100,00" required class="mt-1 h-11 w-44 rounded-[6px] border border-input bg-background px-3 text-sm font-bold">
                    </div>
                    <button type="submit" class="h-11 rounded-[6px] bg-primary px-5 text-sm font-bold text-primary-foreground hover:opacity-95">
                        Abrir caixa agora
                    </button>
                </form>
            </div>
        @endif

        {{-- Busca e leitor de código de barras --}}
        <div class="flex gap-2">
            <div class="relative flex-1">
                <label for="pos_search" class="sr-only">Buscar produto ou bipar código de barras</label>
                <input
                    id="pos_search"
                    x-ref="searchInput"
                    x-model="search"
                    @keydown.enter.prevent="handleSearchEnter()"
                    type="search"
                    placeholder="Buscar produto ou bipar código de barras... (F2)"
                    class="h-11 w-full rounded-[12px] border border-input bg-card px-4 pr-14 text-sm font-medium shadow-sm"
                >
                <kbd class="pointer-events-none absolute top-1/2 right-3 -translate-y-1/2 rounded-[6px] bg-muted px-2 py-0.5 text-[11px] font-bold text-muted-foreground">F2</kbd>
            </div>
            <button type="button" @click="startCamera()" class="h-11 rounded-[12px] border border-input bg-card px-4 text-xs font-bold hover:bg-muted">
                Câmera
            </button>
        </div>

        {{-- Categorias --}}
        <div class="flex flex-wrap gap-2" role="group" aria-label="Filtrar por categoria">
            <button type="button" @click="selectedCategory = 'all'" :class="selectedCategory === 'all' ? 'bg-primary text-primary-foreground border-primary' : 'bg-card text-foreground border-border hover:bg-muted'" class="rounded-[32px] border px-4 py-2 text-xs font-bold">
                Todos
            </button>
            @foreach($categories as $cat)
                <button type="button" @click="selectedCategory = '{{ $cat->id }}'" :class="selectedCategory === '{{ $cat->id }}' ? 'bg-primary text-primary-foreground border-primary' : 'bg-card text-foreground border-border hover:bg-muted'" class="rounded-[32px] border px-4 py-2 text-xs font-bold">
                    {{ $cat->name }}
                </button>
            @endforeach
        </div>

        {{-- Grade de produtos --}}
        <template x-if="filteredProducts.length === 0">
            <div class="rounded-[24px] border border-border bg-card p-8 text-center">
                <div class="text-base font-extrabold">Nenhum produto encontrado</div>
                <p class="mt-1 text-sm text-muted-foreground">Cadastre seus itens ou limpe a busca para começar a vender.</p>
                <a href="{{ route('products.index') }}" class="mt-4 inline-flex h-10 items-center rounded-[32px] bg-primary px-5 text-xs font-bold text-primary-foreground">
                    Ir para Produtos e estoque
                </a>
            </div>
        </template>

        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3" x-show="filteredProducts.length > 0">
            <template x-for="product in filteredProducts" :key="product.id">
                <button
                    type="button"
                    @click="addProduct(product)"
                    class="flex flex-col justify-between gap-2 rounded-[16px] border border-border bg-card p-4 text-left shadow-sm transition hover:border-primary active:scale-[0.99]"
                >
                    <div class="flex w-full items-start justify-between gap-2">
                        <span class="text-[11px] font-semibold text-muted-foreground" x-text="product.sku || product.barcode || 'Item'"></span>
                        <span
                            x-show="product.track_stock"
                            :class="product.low_stock ? 'bg-warning/15 text-warning' : 'bg-success/12 text-success'"
                            class="rounded-[32px] px-2 py-0.5 text-[11px] font-bold"
                            x-text="product.stock_qty + ' un'"
                        ></span>
                    </div>
                    <div class="line-clamp-2 text-sm font-bold text-foreground" x-text="product.display_name"></div>
                    <div class="flex w-full items-center justify-between pt-1">
                        <span class="text-base font-extrabold tracking-tight text-primary-text tabular-nums" x-text="window.formatBrl(product.price_cents)"></span>
                        <span class="rounded-[6px] bg-primary/12 px-2 py-0.5 text-xs font-extrabold text-primary-text">+</span>
                    </div>
                </button>
            </template>
        </div>

        {{-- Banner última venda concluída --}}
        <div x-show="lastSale" x-transition class="rounded-[24px] border border-success/30 bg-card p-4 shadow-sm" style="display:none">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <div class="text-xs font-bold text-success">Venda concluída</div>
                    <div class="text-base font-extrabold">
                        Recibo <span x-text="lastSale?.code"></span> · <span x-text="window.formatBrl(lastSale?.total_cents)"></span>
                        <template x-if="lastSale && lastSale.change_cents > 0">
                            <span class="ml-2 text-primary-text">(Troco: <span x-text="window.formatBrl(lastSale.change_cents)"></span>)</span>
                        </template>
                    </div>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a :href="lastSale?.receipt_url" class="rounded-[6px] border border-input bg-background px-3 py-2 text-xs font-bold hover:bg-muted">Ver recibo</a>
                    <a :href="lastSale?.thermal_url" target="_blank" class="rounded-[6px] bg-primary px-3 py-2 text-xs font-bold text-primary-foreground">Imprimir 80mm</a>
                    <a :href="lastSale?.pdf_url" target="_blank" class="rounded-[6px] border border-input bg-background px-3 py-2 text-xs font-bold hover:bg-muted">PDF</a>
                </div>
            </div>
        </div>
    </div>

    {{-- Coluna direita: Sacola, desconto, pagamento misto e finalizar (desktop) --}}
    <aside data-testid="pos-cart" class="hidden flex-col justify-between rounded-[24px] border border-border bg-card p-5 shadow-sm xl:flex">
        @include('pos.partials.cart-panel')
    </aside>

    {{-- Barra móvel da sacola --}}
    <div class="fixed right-4 bottom-24 left-4 z-30 xl:hidden" x-show="itemCount > 0" style="display:none">
        <button type="button" @click="mobileCartOpen = true" class="flex h-14 w-full items-center justify-between rounded-[32px] bg-primary px-5 text-sm font-extrabold text-primary-foreground shadow-2xl">
            <span>Sacola · <span x-text="itemCount"></span> item(ns)</span>
            <span>Cobrar <span x-text="window.formatBrl(totalCents)"></span> →</span>
        </button>
    </div>

    {{-- Bottom sheet mobile da sacola --}}
    <div x-show="mobileCartOpen" x-transition class="fixed inset-0 z-50 flex items-end bg-foreground/40 xl:hidden" style="display:none" @click.self="mobileCartOpen = false">
        <div class="max-h-[85vh] w-full overflow-y-auto rounded-t-[40px] border-t border-border bg-card p-6 shadow-2xl">
            <div class="mb-3 flex justify-end">
                <button type="button" @click="mobileCartOpen = false" class="rounded-[12px] bg-muted px-3 py-1.5 text-xs font-bold">Fechar</button>
            </div>
            @include('pos.partials.cart-panel')
        </div>
    </div>

    {{-- Modal Pix QR --}}
    <div x-show="pixModal" x-transition class="fixed inset-0 z-50 flex items-center justify-center bg-foreground/40 p-4" style="display:none" @click.self="pixModal = null">
        <div class="w-full max-w-sm rounded-[32px] border border-border bg-card p-6 text-center shadow-2xl">
            <h2 class="text-lg font-extrabold">Cobrança Pix (BR Code estático)</h2>
            <p class="mt-1 text-xs text-muted-foreground">O cliente lê o QR abaixo e você confirma o recebimento no app do seu banco.</p>
            <div class="my-4 text-2xl font-extrabold text-primary-text tabular-nums" x-text="window.formatBrl(pixModal?.amount_cents)"></div>
            <div class="mx-auto flex w-56 items-center justify-center rounded-[16px] border border-border bg-white p-3" x-html="pixModal?.qr_svg"></div>
            <textarea readonly class="mt-3 h-16 w-full rounded-[6px] border border-input bg-background p-2 text-[11px]" x-text="pixModal?.payload"></textarea>
            <div class="mt-4 flex gap-2">
                <button type="button" @click="navigator.clipboard?.writeText(pixModal.payload); window.dispatchEvent(new CustomEvent('pos-toast', { detail: 'Pix Copia e Cola copiado!' }))" class="h-10 flex-1 rounded-[6px] border border-input bg-background text-xs font-bold">Copiar código</button>
                <button type="button" @click="activeMethod = 'pix'; addPayment(pixModal.amount_cents); pixModal = null" class="h-10 flex-1 rounded-[6px] bg-primary text-xs font-bold text-primary-foreground">Confirmar recebido</button>
            </div>
        </div>
    </div>

    {{-- Modal câmera código de barras --}}
    <div x-show="cameraOpen" x-transition class="fixed inset-0 z-50 flex items-center justify-center bg-foreground/60 p-4" style="display:none">
        <div class="w-full max-w-md rounded-[32px] border border-border bg-card p-5 shadow-2xl">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-extrabold">Aponte para o código de barras</h2>
                <button type="button" @click="stopCamera()" class="rounded-[12px] bg-muted px-3 py-1 text-xs font-bold">Fechar</button>
            </div>
            <video x-ref="cameraVideo" playsinline muted class="mt-3 aspect-video w-full rounded-[16px] bg-background object-cover"></video>
        </div>
    </div>
</div>
@endsection
