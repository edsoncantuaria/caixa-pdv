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
    class="grid gap-6 xl:grid-cols-[1fr_400px]"
>
    {{-- Coluna principal: status do balcão, busca, mais vendidos e catálogo --}}
    <div class="min-w-0 space-y-5">
        <h2 class="sr-only">Venda rápida</h2>
        <div class="flex items-center justify-between gap-3">
            <div class="flex min-w-0 items-center gap-x-4 gap-y-1">
                <h1 class="hidden truncate text-base font-bold text-primary-text sm:block">{{ $store->name }}</h1>
                @if($activeRegister)
                    <span class="inline-flex shrink-0 items-center gap-2 text-sm font-medium text-foreground">
                        <span class="h-2 w-2 rounded-full bg-success"></span>
                        Caixa #{{ $activeRegister->code }} aberto
                    </span>
                    <span class="hidden truncate text-sm text-muted-foreground sm:inline">{{ auth()->user()->name }}</span>
                @else
                    <a href="{{ route('cash.index') }}" class="rounded-[8px] bg-warning/15 px-3 py-1 text-xs font-semibold text-warning hover:underline">Caixa fechado · Abrir agora</a>
                @endif
            </div>
            <div class="flex shrink-0 items-center gap-2">
                <span x-show="online" class="inline-flex items-center gap-1.5 rounded-[8px] bg-success/12 px-2.5 py-1 text-xs font-semibold text-success"><span class="h-1.5 w-1.5 rounded-full bg-success"></span>Online</span>
                <span x-show="!online" class="rounded-[8px] bg-warning/15 px-2.5 py-1 text-xs font-semibold text-warning" style="display:none">Offline, vendas ficam na fila local</span>
                <button type="button" x-show="offlineQueue.length > 0" @click="syncOfflineQueue()" class="rounded-[8px] bg-info/15 px-2.5 py-1 text-xs font-semibold text-info" style="display:none">
                    Sincronizar (<span x-text="offlineQueue.length"></span>)
                </button>
                <button type="button" @click="kickDrawer()" aria-label="Abrir gaveta" class="inline-flex h-10 items-center gap-2 rounded-[8px] border border-input bg-card px-2.5 text-xs font-semibold hover:bg-muted sm:px-3">
                    <svg class="h-4 w-4 text-primary-text" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="12" x="2" y="6" rx="2"/><path d="M9 12h6"/></svg>
                    <span class="hidden sm:inline">Abrir gaveta</span>
                </button>
            </div>
        </div>

        @if(! $activeRegister)
            <div class="rounded-[12px] border border-warning/30 bg-card p-5 shadow-soft">
                <h2 class="text-base font-bold">O caixa está fechado</h2>
                <p class="mt-1 text-sm text-muted-foreground">Informe o fundo de troco que está na gaveta para liberar vendas e recibos.</p>
                <form method="POST" action="{{ route('cash.open') }}" class="mt-3 flex flex-wrap items-end gap-3">
                    @csrf
                    <div>
                        <label for="quick_open_float" class="block text-xs font-semibold">Fundo de troco (R$)</label>
                        <input id="quick_open_float" name="opening_float" value="100,00" required class="mt-1 h-11 w-40 rounded-[8px] border border-input bg-background px-3 text-sm font-bold tabular-nums">
                    </div>
                    <button type="submit" class="h-11 rounded-[8px] bg-primary px-5 text-sm font-semibold text-primary-foreground hover:brightness-95">Abrir caixa agora</button>
                </form>
            </div>
        @endif

        {{-- Busca + scanner --}}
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

        {{-- Banner da última venda --}}
        <div x-show="lastSale" x-transition class="rounded-[12px] border border-success/30 bg-card p-4 shadow-soft" style="display:none">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <div class="text-xs font-semibold text-success">Venda concluída</div>
                    <div class="text-base font-bold">
                        Recibo <span x-text="lastSale?.code"></span> · <span class="tabular-nums" x-text="window.formatBrl(lastSale?.total_cents)"></span>
                        <template x-if="lastSale && lastSale.change_cents > 0">
                            <span class="ml-2 text-primary-text">Troco <span class="tabular-nums" x-text="window.formatBrl(lastSale.change_cents)"></span></span>
                        </template>
                    </div>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a :href="lastSale?.receipt_url" class="rounded-[8px] border border-input bg-background px-3 py-2 text-xs font-semibold hover:bg-muted">Ver recibo</a>
                    <a :href="lastSale?.thermal_url" target="_blank" class="rounded-[8px] bg-primary px-3 py-2 text-xs font-semibold text-primary-foreground">Imprimir 80 mm</a>
                    <a :href="lastSale?.pdf_url" target="_blank" class="rounded-[8px] border border-input bg-background px-3 py-2 text-xs font-semibold hover:bg-muted">PDF</a>
                </div>
            </div>
        </div>

        {{-- Mais vendidos (só aparece com histórico de vendas, sem busca e sem filtro) --}}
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

        {{-- Categorias --}}
        <div class="-mx-4 flex gap-2 overflow-x-auto px-4 pb-1 sm:mx-0 sm:flex-wrap sm:overflow-visible sm:px-0" role="group" aria-label="Filtrar por categoria">
            <button type="button" @click="selectedCategory = 'all'" :class="selectedCategory === 'all' ? 'bg-foreground text-background border-foreground' : 'bg-card text-foreground border-border hover:bg-muted'" class="h-10 shrink-0 rounded-[999px] border px-4 text-sm font-semibold">Todos</button>
            @foreach($categories as $cat)
                <button type="button" @click="selectedCategory = '{{ $cat->id }}'" :class="selectedCategory === '{{ $cat->id }}' ? 'bg-foreground text-background border-foreground' : 'bg-card text-foreground border-border hover:bg-muted'" class="h-10 shrink-0 rounded-[999px] border px-4 text-sm font-semibold">{{ $cat->name }}</button>
            @endforeach
        </div>

        {{-- Catálogo --}}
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
    </div>

    {{-- Coluna direita: Sacola limpa estilo Square/Shopify POS --}}
    <aside data-testid="pos-cart" class="sticky top-5 hidden h-[calc(100vh-2.5rem)] flex-col justify-between overflow-hidden rounded-[12px] border border-border bg-card shadow-soft xl:flex">
        @include('pos.partials.cart-panel')
    </aside>

    {{-- Barra móvel da sacola --}}
    <div class="fixed right-4 bottom-24 left-4 z-30 xl:hidden" x-show="itemCount > 0" style="display:none">
        <button type="button" @click="mobileCartOpen = true" class="flex h-14 w-full items-center justify-between rounded-[999px] bg-primary px-5 text-sm font-bold text-primary-foreground shadow-float">
            <span><span x-text="itemCount"></span> <span x-text="itemCount === 1 ? 'item' : 'itens'"></span></span>
            <span>Cobrar · <span x-text="window.formatBrl(totalCents)"></span> →</span>
        </button>
    </div>

    {{-- Bottom sheet mobile da sacola --}}
    <div x-show="mobileCartOpen" x-transition class="fixed inset-0 z-50 flex items-end bg-foreground/40 xl:hidden" style="display:none" @click.self="mobileCartOpen = false">
        <div class="flex max-h-[85vh] w-full flex-col overflow-hidden rounded-t-[20px] border-t border-border bg-card shadow-float">
            <div class="flex justify-end px-5 pt-4">
                <button type="button" @click="mobileCartOpen = false" class="rounded-[12px] bg-muted px-3 py-1.5 text-sm font-semibold">Fechar</button>
            </div>
            @include('pos.partials.cart-panel')
        </div>
    </div>

    {{-- MODAL DE COBRANÇA & PAGAMENTO MISTO (Tender Screen estilo Square / Clover) --}}
    <div x-show="tenderOpen" x-transition class="fixed inset-0 z-50 flex items-center justify-center bg-foreground/50 p-4 backdrop-blur-xs" style="display:none" @click.self="tenderOpen = false">
        <div data-testid="tender-modal" class="grid w-full max-w-4xl overflow-hidden rounded-[16px] border border-border bg-card shadow-float md:grid-cols-[1.25fr_1fr]">
            {{-- Esquerda: formas de pagamento + valores rápidos + teclado numérico --}}
            <div class="space-y-5 p-6">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-bold tracking-tight">Forma de pagamento</h2>
                    <button type="button" @click="tenderOpen = false" class="rounded-[8px] px-2.5 py-1 text-sm font-semibold text-muted-foreground hover:bg-muted">ESC para voltar</button>
                </div>

                <div x-show="errorMsg" class="rounded-[12px] border border-destructive/30 bg-destructive/10 px-3 py-2 text-xs font-semibold text-destructive" role="alert" x-text="errorMsg" style="display:none"></div>

                {{-- 6 blocos táteis de pagamento --}}
                <div class="grid grid-cols-3 gap-2.5">
                    @foreach([
                        'pix' => 'Pix',
                        'cash' => 'Dinheiro',
                        'debit' => 'Débito',
                        'credit' => 'Crédito',
                        'voucher' => 'Vale',
                        'other' => 'Outro',
                    ] as $key => $label)
                        <button
                            type="button"
                            @click="activeMethod = '{{ $key }}'"
                            :class="activeMethod === '{{ $key }}' ? 'bg-primary text-primary-foreground border-primary shadow-sm' : 'bg-background text-foreground border-border hover:border-primary/60'"
                            class="flex h-16 flex-col items-center justify-center gap-1 rounded-[8px] border text-sm font-semibold transition"
                        >
                            <span>{{ $label }}</span>
                        </button>
                    @endforeach
                </div>

                {{-- Ação rápida de QR Pix quando Pix estiver ativo --}}
                <div x-show="activeMethod === 'pix'" class="flex items-center justify-between rounded-[8px] border border-border bg-background px-4 py-3">
                    <div class="text-xs">
                        <div class="font-bold">QR Code Pix (BR Code)</div>
                        <div class="text-muted-foreground">Gera o código com o valor restante</div>
                    </div>
                    <button type="button" @click="openPixQr()" class="h-9 rounded-[8px] border border-primary bg-primary/12 px-3.5 text-sm font-semibold text-primary-text">
                        Mostrar QR Pix
                    </button>
                </div>

                {{-- Valores rápidos (exato + cédulas) --}}
                <div class="space-y-2">
                    <div class="text-sm font-semibold text-muted-foreground">Valores rápidos</div>
                    <div class="flex flex-wrap gap-2">
                        <template x-for="bill in quickBills" :key="bill">
                            <button type="button" @click="addPayment(bill)" class="h-9 rounded-[999px] border border-border bg-background px-3.5 text-sm font-semibold hover:border-primary" x-text="(bill === (remainingCents || totalCents) ? 'Exato ' : '') + window.formatBrl(bill)"></button>
                        </template>
                    </div>
                </div>

                {{-- Entrada de valor parcial/recebido + teclado numérico tátil 3x4 --}}
                <div class="space-y-2.5">
                    <div class="flex gap-2">
                        <input
                            x-model="paymentInput"
                            @keydown.enter.prevent="addPayment()"
                            placeholder="Valor parcial ou recebido"
                            aria-label="Valor parcial ou recebido"
                            class="h-11 flex-1 rounded-[8px] border border-input bg-background px-3.5 text-base font-bold tabular-nums"
                        >
                        <button type="button" @click="addPayment()" class="h-11 rounded-[8px] border border-primary bg-primary/12 px-4 text-sm font-semibold text-primary-text hover:bg-primary/20">
                            + Somar
                        </button>
                    </div>

                    <div class="grid grid-cols-3 gap-2 rounded-[16px] bg-background p-2.5">
                        @foreach(['1','2','3','4','5','6','7','8','9','00','0'] as $k)
                            <button type="button" @click="keypadPress('{{ $k }}')" class="h-11 rounded-[8px] border border-border bg-card text-sm font-bold hover:bg-muted active:scale-95">{{ $k }}</button>
                        @endforeach
                        <button type="button" @click="keypadPress('back')" aria-label="Apagar dígito" class="h-11 rounded-[8px] border border-border bg-card text-sm font-bold text-destructive hover:bg-muted">⌫</button>
                    </div>
                </div>
            </div>

            {{-- Direita: Resumo da venda, pagamento misto, troco gigante e confirmar --}}
            <div class="flex flex-col justify-between border-t border-border bg-muted/50 p-6 md:border-t-0 md:border-l">
                <div class="space-y-4">
                    <div class="flex items-baseline justify-between border-b border-border pb-3">
                        <span class="text-sm font-semibold text-muted-foreground">Total da venda</span>
                        <span class="text-2xl font-bold tracking-tight tabular-nums" x-text="window.formatBrl(totalCents)"></span>
                    </div>

                    {{-- Lista de pagamentos lançados --}}
                    <div class="rounded-[16px] border border-border bg-card p-4 space-y-2.5">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-bold">Pagamentos lançados</span>
                            <span class="rounded-[999px] bg-primary/12 px-2.5 py-0.5 text-[11px] font-bold text-primary-text" x-text="payments.length > 1 ? 'Misto' : (payments.length === 1 ? '1 forma' : 'Integral')"></span>
                        </div>

                        <div x-show="payments.length === 0" class="text-xs text-muted-foreground">
                            Clique em "+ Somar" para dividir, ou confirme direto o valor integral em <strong x-text="methodLabel(activeMethod)"></strong>.
                        </div>

                        <template x-for="(p, idx) in payments" :key="idx">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-bold" x-text="methodLabel(p.method)"></span>
                                <div class="flex items-center gap-2">
                                    <span class="font-bold tabular-nums" x-text="window.formatBrl(p.amount_cents)"></span>
                                    <button type="button" @click="removePayment(idx)" aria-label="Remover pagamento" class="rounded-[6px] px-1.5 py-0.5 font-bold text-destructive hover:bg-destructive/10">×</button>
                                </div>
                            </div>
                        </template>

                        <div class="flex justify-between border-t border-border pt-2.5 text-sm font-semibold">
                            <span>Saldo restante</span>
                            <span class="tabular-nums" :class="remainingCents > 0 ? 'text-warning' : 'text-success'" x-text="window.formatBrl(payments.length === 0 ? 0 : remainingCents)"></span>
                        </div>
                    </div>

                    {{-- Caixa verde-sucesso de Troco gigante --}}
                    <div x-show="changeCents > 0" class="rounded-[12px] bg-success p-4 text-center text-primary-foreground shadow-sm" style="display:none">
                        <div class="text-sm font-semibold">Troco a devolver</div>
                        <div class="mt-1 text-3xl font-bold tracking-tight tabular-nums" x-text="window.formatBrl(changeCents)"></div>
                    </div>
                </div>

                <div class="mt-6 space-y-2">
                    <button
                        type="button"
                        @click="finalizeSale()"
                        :disabled="submitting"
                        class="flex h-14 w-full flex-col items-center justify-center rounded-[8px] bg-primary text-primary-foreground transition hover:brightness-95 disabled:opacity-50"
                    >
                        <span class="text-sm font-bold" x-text="submitting ? 'Finalizando...' : 'Confirmar e emitir recibo'"></span>
                        <span class="text-[11px]">Atalho F4</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Pix QR --}}
    <div x-show="pixModal" x-transition class="fixed inset-0 z-50 flex items-center justify-center bg-foreground/50 p-4" style="display:none" @click.self="pixModal = null">
        <div class="w-full max-w-sm rounded-[16px] border border-border bg-card p-6 text-center shadow-float">
            <h2 class="text-lg font-bold">Cobrança Pix (BR Code estático)</h2>
            <p class="mt-1 text-xs text-muted-foreground">O cliente lê o QR abaixo e você confirma o recebimento no app do seu banco.</p>
            <div class="my-4 text-2xl font-bold text-primary-text tabular-nums" x-text="window.formatBrl(pixModal?.amount_cents)"></div>
            <div class="mx-auto flex w-56 items-center justify-center rounded-[16px] border border-border bg-white p-3" x-html="pixModal?.qr_svg"></div>
            <textarea readonly class="mt-3 h-16 w-full rounded-[6px] border border-input bg-background p-2 text-[11px]" x-text="pixModal?.payload"></textarea>
            <div class="mt-4 flex gap-2">
                <button type="button" @click="navigator.clipboard?.writeText(pixModal.payload); window.dispatchEvent(new CustomEvent('pos-toast', { detail: 'Pix Copia e Cola copiado!' }))" class="h-10 flex-1 rounded-[8px] border border-input bg-background text-sm font-semibold">Copiar código</button>
                <button type="button" @click="activeMethod = 'pix'; addPayment(pixModal.amount_cents); pixModal = null" class="h-10 flex-1 rounded-[8px] bg-primary text-sm font-semibold text-primary-foreground">Confirmar recebido</button>
            </div>
        </div>
    </div>

    {{-- Modal câmera código de barras --}}
    <div x-show="cameraOpen" x-transition class="fixed inset-0 z-50 flex items-center justify-center bg-foreground/60 p-4" style="display:none">
        <div class="w-full max-w-md rounded-[999px] border border-border bg-card p-5 shadow-float">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-bold">Aponte para o código de barras</h2>
                <button type="button" @click="stopCamera()" class="rounded-[12px] bg-muted px-3 py-1 text-sm font-semibold">Fechar</button>
            </div>
            <video x-ref="cameraVideo" playsinline muted class="mt-3 aspect-video w-full rounded-[16px] bg-background object-cover"></video>
        </div>
    </div>
</div>
@endsection
