<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Painel de balcão do Point Of Sale (P.O.S.) para venda rápida, caixa do dia, estoque e recibos.">
    <meta name="theme-color" content="#0E7478">
    <title>@yield('title', 'Point Of Sale · P.O.S.')</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/brand/apple-touch-icon.png">
    <link rel="manifest" href="/manifest.webmanifest">
    <script>
        if (localStorage.getItem('pos_theme') === 'dark' || (!localStorage.getItem('pos_theme') && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        }
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-background text-foreground antialiased" x-data="{ pinModal: false, toastMsg: @js(session('toast')), init() { if (this.toastMsg) setTimeout(() => this.toastMsg = null, 4000); window.addEventListener('pos-toast', (e) => { this.toastMsg = e.detail; setTimeout(() => this.toastMsg = null, 3500); }); } }">

{{-- Toast único no topo --}}
<div x-show="toastMsg" x-transition class="fixed top-4 left-1/2 z-50 -translate-x-1/2 rounded-[32px] border border-border bg-card px-5 py-3 text-sm font-semibold text-foreground shadow-lg" role="status" aria-live="polite" style="display:none">
    <span x-text="toastMsg"></span>
</div>

<div class="flex min-h-screen">
    {{-- Barra lateral desktop --}}
    <aside class="hidden w-60 shrink-0 flex-col justify-between border-r border-border bg-card px-4 py-5 lg:flex">
        <div class="space-y-6">
            <a href="{{ route('pos.index') }}" class="flex items-center gap-3 px-2">
                <img src="/brand/mark-light.svg" alt="P.O.S." class="h-9 w-9 dark:hidden">
                <img src="/brand/mark-dark.svg" alt="P.O.S." class="hidden h-9 w-9 dark:block">
                <div class="min-w-0">
                    <div class="truncate text-base font-extrabold tracking-tight">Point Of Sale</div>
                    <div class="truncate text-xs text-muted-foreground">{{ auth()->user()->store->name }}</div>
                </div>
            </a>

            <nav aria-label="Menu principal" class="space-y-5">
                <div class="space-y-1">
                    <div class="px-3 text-xs font-bold text-muted-foreground">Balcão</div>
                    <a href="{{ route('pos.index') }}" class="flex items-center justify-between rounded-[12px] px-3 py-2.5 text-sm font-semibold transition {{ request()->routeIs('pos.*') ? 'bg-primary/12 text-primary-text font-bold' : 'text-foreground hover:bg-muted' }}">
                        <span>Venda rápida</span>
                        <kbd class="rounded-[6px] bg-muted px-1.5 py-0.5 text-[11px] font-bold text-muted-foreground">F2</kbd>
                    </a>
                    <a href="{{ route('cash.index') }}" class="flex items-center justify-between rounded-[12px] px-3 py-2.5 text-sm font-semibold transition {{ request()->routeIs('cash.*') ? 'bg-primary/12 text-primary-text font-bold' : 'text-foreground hover:bg-muted' }}">
                        <span>Caixa do dia</span>
                    </a>
                    <a href="{{ route('sales.index') }}" class="flex items-center justify-between rounded-[12px] px-3 py-2.5 text-sm font-semibold transition {{ request()->routeIs('sales.*', 'receipts.*') ? 'bg-primary/12 text-primary-text font-bold' : 'text-foreground hover:bg-muted' }}">
                        <span>Vendas e recibos</span>
                    </a>
                </div>

                <div class="space-y-1">
                    <div class="px-3 text-xs font-bold text-muted-foreground">Loja</div>
                    <a href="{{ route('products.index') }}" class="flex items-center justify-between rounded-[12px] px-3 py-2.5 text-sm font-semibold transition {{ request()->routeIs('products.*') ? 'bg-primary/12 text-primary-text font-bold' : 'text-foreground hover:bg-muted' }}">
                        <span>Produtos e estoque</span>
                    </a>
                    @can('view-reports')
                    <a href="{{ route('reports.index') }}" class="flex items-center justify-between rounded-[12px] px-3 py-2.5 text-sm font-semibold transition {{ request()->routeIs('reports.*') ? 'bg-primary/12 text-primary-text font-bold' : 'text-foreground hover:bg-muted' }}">
                        <span>Relatórios</span>
                    </a>
                    @endcan
                </div>

                <div class="space-y-1">
                    <div class="px-3 text-xs font-bold text-muted-foreground">Conectar e conta</div>
                    @can('manage-integrations')
                    <a href="{{ route('integrations.index') }}" class="flex items-center justify-between rounded-[12px] px-3 py-2.5 text-sm font-semibold transition {{ request()->routeIs('integrations.*') ? 'bg-primary/12 text-primary-text font-bold' : 'text-foreground hover:bg-muted' }}">
                        <span>Integrações e API</span>
                    </a>
                    @endcan
                    <a href="{{ route('settings.index') }}" class="flex items-center justify-between rounded-[12px] px-3 py-2.5 text-sm font-semibold transition {{ request()->routeIs('settings.*') ? 'bg-primary/12 text-primary-text font-bold' : 'text-foreground hover:bg-muted' }}">
                        <span>Configurações</span>
                    </a>
                </div>
            </nav>
        </div>

        <div class="space-y-3 border-t border-border pt-4">
            <div class="flex items-center justify-between px-2">
                <div class="min-w-0">
                    <div class="truncate text-xs font-bold">{{ auth()->user()->name }}</div>
                    <div class="text-xs text-muted-foreground">{{ auth()->user()->roleLabel() }}</div>
                </div>
                <button type="button" @click="pinModal = true" class="rounded-[6px] border border-input bg-background px-2.5 py-1.5 text-xs font-semibold hover:bg-muted">
                    Trocar PIN
                </button>
            </div>
            <div class="flex items-center gap-2 px-1">
                <button type="button" onclick="window.posTheme.toggle()" class="flex-1 rounded-[6px] border border-input bg-background px-3 py-1.5 text-xs font-semibold hover:bg-muted">
                    Claro / Escuro
                </button>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded-[6px] border border-input bg-background px-3 py-1.5 text-xs font-semibold text-destructive hover:bg-muted">
                        Sair
                    </button>
                </form>
            </div>
            <div class="px-2 text-[11px] text-muted-foreground">
                feito por <a href="https://edsondev.com.br" target="_blank" rel="noopener" class="font-semibold text-primary-text underline">edsondev.com.br</a>
            </div>
        </div>
    </aside>

    {{-- Conteúdo principal --}}
    <div class="flex min-w-0 flex-1 flex-col">
        {{-- Topo mobile --}}
        <header class="flex items-center justify-between border-b border-border bg-card px-4 py-3 lg:hidden">
            <a href="{{ route('pos.index') }}" class="flex items-center gap-2.5">
                <img src="/brand/mark-light.svg" alt="P.O.S." class="h-8 w-8 dark:hidden">
                <img src="/brand/mark-dark.svg" alt="P.O.S." class="hidden h-8 w-8 dark:block">
                <span class="font-extrabold tracking-tight">P.O.S.</span>
            </a>
            <div class="flex items-center gap-2">
                <button type="button" @click="pinModal = true" class="rounded-[6px] border border-input px-2.5 py-1.5 text-xs font-semibold">PIN</button>
                <button type="button" onclick="window.posTheme.toggle()" class="rounded-[6px] border border-input px-2.5 py-1.5 text-xs font-semibold">Tema</button>
            </div>
        </header>

        <main class="flex-1 px-4 py-5 pb-28 lg:px-7 lg:py-6 lg:pb-8">
            @if($errors->any())
                <div class="mb-4 rounded-[16px] border border-destructive/30 bg-destructive/10 px-4 py-3 text-sm font-medium text-destructive" role="alert">
                    <ul class="list-disc space-y-1 pl-4">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

{{-- Barra inferior flutuante no celular --}}
<nav aria-label="Navegação rápida" class="glass-surface fixed right-4 bottom-4 left-4 z-40 flex h-16 items-center justify-around rounded-[32px] border border-border px-2 shadow-2xl lg:hidden">
    <a href="{{ route('pos.index') }}" class="flex flex-col items-center px-3 py-1 text-xs font-bold {{ request()->routeIs('pos.*') ? 'text-primary-text' : 'text-muted-foreground' }}">
        <span>Vender</span>
    </a>
    <a href="{{ route('cash.index') }}" class="flex flex-col items-center px-3 py-1 text-xs font-bold {{ request()->routeIs('cash.*') ? 'text-primary-text' : 'text-muted-foreground' }}">
        <span>Caixa</span>
    </a>
    <a href="{{ route('products.index') }}" class="flex flex-col items-center px-3 py-1 text-xs font-bold {{ request()->routeIs('products.*') ? 'text-primary-text' : 'text-muted-foreground' }}">
        <span>Estoque</span>
    </a>
    <a href="{{ route('sales.index') }}" class="flex flex-col items-center px-3 py-1 text-xs font-bold {{ request()->routeIs('sales.*', 'receipts.*') ? 'text-primary-text' : 'text-muted-foreground' }}">
        <span>Recibos</span>
    </a>
    <a href="{{ route('settings.index') }}" class="flex flex-col items-center px-3 py-1 text-xs font-bold {{ request()->routeIs('settings.*', 'reports.*', 'integrations.*') ? 'text-primary-text' : 'text-muted-foreground' }}">
        <span>Mais</span>
    </a>
</nav>

{{-- Modal troca rápida de operador por PIN --}}
<div x-show="pinModal" x-transition class="fixed inset-0 z-50 flex items-end justify-center bg-foreground/40 p-4 sm:items-center" style="display:none" @click.self="pinModal = false">
    <div class="w-full max-w-sm rounded-[32px] border border-border bg-card p-6 shadow-2xl">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-extrabold tracking-tight">Trocar operador por PIN</h2>
            <button type="button" @click="pinModal = false" class="rounded-[12px] px-2.5 py-1 text-sm font-bold text-muted-foreground hover:bg-muted">Fechar</button>
        </div>
        <p class="mt-1 text-xs text-muted-foreground">Digite o PIN de 4 a 6 dígitos para assumir o balcão sem sair da tela.</p>
        <form method="POST" action="{{ route('operator.pin') }}" class="mt-4 space-y-4">
            @csrf
            <div>
                <label for="operator_pin" class="block text-xs font-bold text-foreground">PIN do operador</label>
                <input id="operator_pin" name="pin" type="password" inputmode="numeric" pattern="[0-9]{4,6}" maxlength="6" required autofocus class="mt-1 h-11 w-full rounded-[6px] border border-input bg-background px-3 text-center text-lg font-extrabold tracking-widest">
            </div>
            <button type="submit" class="h-11 w-full rounded-[6px] bg-primary text-sm font-bold text-primary-foreground hover:opacity-95">
                Assumir balcão
            </button>
        </form>
    </div>
</div>
</body>
</html>
