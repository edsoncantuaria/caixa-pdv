<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Painel de balcão do Point Of Sale (P.O.S.) para venda rápida, caixa do dia, estoque e recibos.">
    <meta name="theme-color" content="#C43E1C">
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
<div x-show="toastMsg" x-transition class="fixed top-4 left-1/2 z-50 -translate-x-1/2 rounded-[999px] border border-border bg-card px-5 py-3 text-sm font-semibold text-foreground shadow-lg" role="status" aria-live="polite" style="display:none">
    <span x-text="toastMsg"></span>
</div>

@php
    $userName = auth()->user()->name;
    $initials = collect(explode(' ', trim($userName)))->filter()->map(fn($p) => mb_strtoupper(mb_substr($p, 0, 1)))->take(2)->implode('');
@endphp

<div class="flex min-h-screen">
    {{-- Rail lateral compacto com ícones Lucide (desktop) --}}
    <aside class="sticky top-0 hidden h-screen w-[84px] shrink-0 flex-col items-center justify-between border-r border-rail-border bg-rail py-4 lg:flex">
        <div class="flex flex-col items-center gap-5">
            <a href="{{ route('pos.index') }}" title="{{ auth()->user()->store->name }}" class="flex flex-col items-center gap-1">
                <img src="/brand/mark-light.svg" alt="P.O.S." class="h-10 w-10">
            </a>

            <nav aria-label="Menu principal" class="flex flex-col items-center gap-1.5">
                <a href="{{ route('pos.index') }}" class="flex w-16 flex-col items-center gap-1 rounded-[10px] py-2 text-[11px] font-bold {{ request()->routeIs('pos.*') ? 'bg-primary text-primary-foreground shadow-sm' : 'text-rail-muted hover:bg-white/10 hover:text-rail-foreground' }}">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M3 9h18"/><path d="M9 21V9"/></svg>
                    <span>Vender</span>
                </a>
                <a href="{{ route('cash.index') }}" class="flex w-16 flex-col items-center gap-1 rounded-[10px] py-2 text-[11px] font-bold {{ request()->routeIs('cash.*') ? 'bg-primary text-primary-foreground shadow-sm' : 'text-rail-muted hover:bg-white/10 hover:text-rail-foreground' }}">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="12" x="2" y="6" rx="2"/><circle cx="12" cy="12" r="2"/><path d="M6 12h.01M18 12h.01"/></svg>
                    <span>Caixa</span>
                </a>
                <a href="{{ route('sales.index') }}" class="flex w-16 flex-col items-center gap-1 rounded-[10px] py-2 text-[11px] font-bold {{ request()->routeIs('sales.*', 'receipts.*') ? 'bg-primary text-primary-foreground shadow-sm' : 'text-rail-muted hover:bg-white/10 hover:text-rail-foreground' }}">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/><path d="M8 7h8"/><path d="M8 11h8"/><path d="M8 15h5"/></svg>
                    <span>Recibos</span>
                </a>
                <a href="{{ route('products.index') }}" class="flex w-16 flex-col items-center gap-1 rounded-[10px] py-2 text-[11px] font-bold {{ request()->routeIs('products.*') ? 'bg-primary text-primary-foreground shadow-sm' : 'text-rail-muted hover:bg-white/10 hover:text-rail-foreground' }}">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 21.73a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73z"/><path d="M12 22V12"/><path d="m3.3 7 7.7 4.73a2 2 0 0 0 2 0L20.7 7"/></svg>
                    <span>Estoque</span>
                </a>
                @can('view-reports')
                <a href="{{ route('reports.index') }}" class="flex w-16 flex-col items-center gap-1 rounded-[10px] py-2 text-[11px] font-bold {{ request()->routeIs('reports.*') ? 'bg-primary text-primary-foreground shadow-sm' : 'text-rail-muted hover:bg-white/10 hover:text-rail-foreground' }}">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/></svg>
                    <span>Relat.</span>
                </a>
                @endcan
                @can('manage-integrations')
                <a href="{{ route('integrations.index') }}" class="flex w-16 flex-col items-center gap-1 rounded-[10px] py-2 text-[11px] font-bold {{ request()->routeIs('integrations.*') ? 'bg-primary text-primary-foreground shadow-sm' : 'text-rail-muted hover:bg-white/10 hover:text-rail-foreground' }}">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22v-5"/><path d="M9 8V2"/><path d="M15 8V2"/><path d="M18 8v5a4 4 0 0 1-4 4h-4a4 4 0 0 1-4-4V8Z"/></svg>
                    <span>API</span>
                </a>
                @endcan
                <a href="{{ route('settings.index') }}" class="flex w-16 flex-col items-center gap-1 rounded-[10px] py-2 text-[11px] font-bold {{ request()->routeIs('settings.*') ? 'bg-primary text-primary-foreground shadow-sm' : 'text-rail-muted hover:bg-white/10 hover:text-rail-foreground' }}">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33h.01a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51h.01a1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82v.01a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1Z"/></svg>
                    <span>Config.</span>
                </a>
            </nav>
        </div>

        <div class="flex flex-col items-center gap-2 border-t border-rail-border pt-3">
            <button type="button" onclick="window.posTheme.toggle()" aria-label="Alternar tema claro e escuro" title="Claro / Escuro" class="flex h-9 w-9 items-center justify-center rounded-[10px] border border-rail-border text-rail-muted hover:bg-white/10 hover:text-rail-foreground">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>
            </button>
            <button type="button" @click="pinModal = true" title="Trocar operador por PIN ({{ $userName }})" class="flex h-10 w-10 items-center justify-center rounded-[12px] bg-rail-foreground text-xs font-bold text-rail hover:opacity-90">
                {{ $initials ?: 'OP' }}<span class="sr-only"> — Trocar operador por PIN</span>
            </button>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" aria-label="Sair da conta" title="Sair" class="flex h-8 w-8 items-center justify-center rounded-[8px] text-rail-muted hover:bg-white/10 hover:text-rail-foreground">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/></svg>
                </button>
            </form>
        </div>
    </aside>

    {{-- Conteúdo principal --}}
    <div class="flex min-w-0 flex-1 flex-col">
        {{-- Topo mobile --}}
        <header class="flex items-center justify-between border-b border-border bg-card px-4 py-3 lg:hidden">
            <a href="{{ route('pos.index') }}" class="flex items-center gap-2.5">
                <img src="/brand/mark-light.svg" alt="P.O.S." class="h-8 w-8 dark:hidden">
                <img src="/brand/mark-dark.svg" alt="P.O.S." class="hidden h-8 w-8 dark:block">
                <span class="font-bold tracking-tight">{{ auth()->user()->store->name }}</span>
            </a>
            <div class="flex items-center gap-2">
                <button type="button" @click="pinModal = true" class="rounded-[6px] border border-input px-2.5 py-1.5 text-xs font-bold">{{ $initials }}</button>
                <button type="button" onclick="window.posTheme.toggle()" class="rounded-[6px] border border-input px-2.5 py-1.5 text-xs font-semibold">Tema</button>
            </div>
        </header>

        <main class="flex-1 px-4 py-5 pb-28 lg:px-6 lg:py-5 lg:pb-6">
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
<nav aria-label="Navegação rápida" class="glass-surface fixed right-4 bottom-4 left-4 z-40 flex h-16 items-center justify-around rounded-[999px] border border-border px-2 shadow-float lg:hidden">
    <a href="{{ route('pos.index') }}" class="flex flex-col items-center gap-0.5 px-3 py-1 text-[11px] font-bold {{ request()->routeIs('pos.*') ? 'text-primary-text' : 'text-muted-foreground' }}">
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M3 9h18"/><path d="M9 21V9"/></svg>
        <span>Vender</span>
    </a>
    <a href="{{ route('cash.index') }}" class="flex flex-col items-center gap-0.5 px-3 py-1 text-[11px] font-bold {{ request()->routeIs('cash.*') ? 'text-primary-text' : 'text-muted-foreground' }}">
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="12" x="2" y="6" rx="2"/><circle cx="12" cy="12" r="2"/><path d="M6 12h.01M18 12h.01"/></svg>
        <span>Caixa</span>
    </a>
    <a href="{{ route('products.index') }}" class="flex flex-col items-center gap-0.5 px-3 py-1 text-[11px] font-bold {{ request()->routeIs('products.*') ? 'text-primary-text' : 'text-muted-foreground' }}">
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 21.73a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73z"/><path d="M12 22V12"/><path d="m3.3 7 7.7 4.73a2 2 0 0 0 2 0L20.7 7"/></svg>
        <span>Estoque</span>
    </a>
    <a href="{{ route('sales.index') }}" class="flex flex-col items-center gap-0.5 px-3 py-1 text-[11px] font-bold {{ request()->routeIs('sales.*', 'receipts.*') ? 'text-primary-text' : 'text-muted-foreground' }}">
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/><path d="M8 7h8"/><path d="M8 11h8"/><path d="M8 15h5"/></svg>
        <span>Recibos</span>
    </a>
    <a href="{{ route('settings.index') }}" class="flex flex-col items-center gap-0.5 px-3 py-1 text-[11px] font-bold {{ request()->routeIs('settings.*', 'reports.*', 'integrations.*') ? 'text-primary-text' : 'text-muted-foreground' }}">
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 6h16"/><path d="M4 12h16"/><path d="M4 18h16"/></svg>
        <span>Mais</span>
    </a>
</nav>

{{-- Modal troca rápida de operador por PIN --}}
<div x-show="pinModal" x-transition class="fixed inset-0 z-50 flex items-end justify-center bg-foreground/40 p-4 sm:items-center" style="display:none" @click.self="pinModal = false">
    <div class="w-full max-w-sm rounded-[999px] border border-border bg-card p-6 shadow-float">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-bold tracking-tight">Trocar operador por PIN</h2>
            <button type="button" @click="pinModal = false" class="rounded-[12px] px-2.5 py-1 text-sm font-bold text-muted-foreground hover:bg-muted">Fechar</button>
        </div>
        <p class="mt-1 text-xs text-muted-foreground">Operador atual: <strong>{{ $userName }}</strong> ({{ auth()->user()->roleLabel() }}). Digite outro PIN para assumir o balcão.</p>
        <form method="POST" action="{{ route('operator.pin') }}" class="mt-4 space-y-4">
            @csrf
            <div>
                <label for="operator_pin" class="block text-xs font-bold text-foreground">PIN do operador</label>
                <input id="operator_pin" name="pin" type="password" inputmode="numeric" pattern="[0-9]{4,6}" maxlength="6" required autofocus class="mt-1 h-11 w-full rounded-[6px] border border-input bg-background px-3 text-center text-lg font-bold tracking-widest">
            </div>
            <button type="submit" class="h-11 w-full rounded-[6px] bg-primary text-sm font-bold text-primary-foreground hover:brightness-95">
                Assumir balcão
            </button>
        </form>
    </div>
</div>
@include('partials.confirm-dialog')
</body>
</html>
