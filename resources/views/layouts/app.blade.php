<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Painel de balcão do Point Of Sale (P.O.S.) para venda rápida, caixa do dia, estoque e recibos.">
    <meta name="theme-color" content="#8A5A00">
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
<body
    class="min-h-screen bg-background text-foreground antialiased"
    x-data="{
        pinModal: false,
        toasts: [],
        toastId: 0,
        toastMsg: @js(session('toast')),
        pushToast(detail) {
            const id = ++this.toastId;
            this.toasts.push({ id, msg: detail });
            if (this.toasts.length > 3) this.toasts.shift();
            setTimeout(() => { this.toasts = this.toasts.filter((t) => t.id !== id); }, 2500);
        },
        init() {
            if (this.toastMsg) this.pushToast(this.toastMsg);
            window.addEventListener('pos-toast', (e) => this.pushToast(e.detail));
        },
    }"
>

{{-- Toasts discretos no canto (2,5 s, máx. 3 na pilha) --}}
<div class="toast-stack" aria-live="polite">
    <template x-for="toast in toasts" :key="toast.id">
        <div class="toast" role="status" x-text="toast.msg"></div>
    </template>
</div>

@php
    $userName = auth()->user()->name;
    $initials = collect(explode(' ', trim($userName)))->filter()->map(fn($p) => mb_strtoupper(mb_substr($p, 0, 1)))->take(2)->implode('');
    $cashOpen = isset($activeRegister) ? $activeRegister !== null : (isset($active) ? $active !== null : null);
    $cashCode = isset($activeRegister) && $activeRegister ? $activeRegister->code : (isset($active) && $active ? $active->code : null);
@endphp

{{-- Barra do app: marca, abas de texto e estado do caixa --}}
<header class="appbar-shell sticky top-0 z-40 border-b border-border bg-background/90 backdrop-blur-md">
    <div class="flex items-center gap-6 px-4 lg:px-8 h-[62px]">
        <a href="{{ route('pos.index') }}" class="flex items-center gap-2.5 font-extrabold tracking-tight">
            <img src="/brand/mark-light.svg" alt="" class="h-9 w-9 dark:hidden">
            <img src="/brand/mark-dark.svg" alt="" class="hidden h-9 w-9 dark:block">
            <span class="text-[17px]">Point Of Sale</span>
            <span class="text-xs font-semibold tracking-[0.08em] text-muted-foreground">P.O.S.</span>
        </a>

        <nav aria-label="Principal" class="hidden h-full items-stretch gap-0.5 sm:flex">
            <a href="{{ route('pos.index') }}" class="relative flex items-center px-4 text-sm font-bold transition-colors {{ request()->routeIs('pos.*') ? 'text-primary-text' : 'text-muted-foreground hover:text-foreground' }}">
                Vender
                @if(request()->routeIs('pos.*'))<span class="absolute inset-x-3.5 bottom-[-1px] h-[3px] rounded-t-[3px] bg-primary"></span>@endif
            </a>
            <a href="{{ route('cash.index') }}" class="relative flex items-center px-4 text-sm font-bold transition-colors {{ request()->routeIs('cash.*') ? 'text-primary-text' : 'text-muted-foreground hover:text-foreground' }}">
                Caixa
                @if(request()->routeIs('cash.*'))<span class="absolute inset-x-3.5 bottom-[-1px] h-[3px] rounded-t-[3px] bg-primary"></span>@endif
            </a>
            <a href="{{ route('receivables.index') }}" class="relative flex items-center px-4 text-sm font-bold transition-colors {{ request()->routeIs('receivables.*') ? 'text-primary-text' : 'text-muted-foreground hover:text-foreground' }}">
                A receber
                @if(request()->routeIs('receivables.*'))<span class="absolute inset-x-3.5 bottom-[-1px] h-[3px] rounded-t-[3px] bg-primary"></span>@endif
            </a>
            <a href="{{ route('products.index') }}" class="relative flex items-center px-4 text-sm font-bold transition-colors {{ request()->routeIs('products.*') ? 'text-primary-text' : 'text-muted-foreground hover:text-foreground' }}">
                Estoque
                @if(request()->routeIs('products.*'))<span class="absolute inset-x-3.5 bottom-[-1px] h-[3px] rounded-t-[3px] bg-primary"></span>@endif
            </a>
            <a href="{{ route('sales.index') }}" class="relative flex items-center px-4 text-sm font-bold transition-colors {{ request()->routeIs('sales.*', 'receipts.*') ? 'text-primary-text' : 'text-muted-foreground hover:text-foreground' }}">
                Recibos
                @if(request()->routeIs('sales.*', 'receipts.*'))<span class="absolute inset-x-3.5 bottom-[-1px] h-[3px] rounded-t-[3px] bg-primary"></span>@endif
            </a>
        </nav>

        <div class="ml-auto flex items-center gap-2.5">
            @if($cashOpen === true)
                <span class="hidden items-center gap-1.5 rounded-[999px] bg-success/12 px-3 py-1 text-xs font-bold text-success-text sm:inline-flex">
                    <span class="h-1.5 w-1.5 rounded-full bg-success"></span>
                    Caixa #{{ $cashCode }} aberto
                </span>
            @elseif($cashOpen === false)
                <a href="{{ route('cash.index') }}" class="hidden rounded-[999px] bg-warning/15 px-3 py-1 text-xs font-bold text-warning-text hover:underline sm:inline-flex">Caixa fechado · abrir</a>
            @endif
            <span class="hidden text-[13px] font-bold text-muted-foreground lg:inline">{{ $userName }}</span>
            <a href="{{ route('reports.index') }}" @can('view-reports') class="hidden h-9 items-center rounded-[8px] px-2 text-xs font-bold text-muted-foreground hover:bg-muted hover:text-foreground md:inline-flex" @endcan>Relat.</a>
            <a href="{{ route('settings.index') }}" class="hidden h-9 items-center rounded-[8px] px-2 text-xs font-bold text-muted-foreground hover:bg-muted hover:text-foreground md:inline-flex">Config.</a>
            <button type="button" onclick="window.posTheme.toggle()" aria-label="Alternar tema claro e escuro" class="flex h-9 w-9 items-center justify-center rounded-[10px] border border-input text-muted-foreground hover:bg-muted hover:text-foreground">
                <svg class="h-4 w-4 icon-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>
                <svg class="h-4 w-4 icon-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>
            </button>
            <button type="button" @click="pinModal = true" title="Trocar operador por PIN ({{ $userName }})" class="flex h-9 w-9 items-center justify-center rounded-[10px] bg-foreground text-xs font-bold text-background hover:opacity-90">
                {{ $initials ?: 'OP' }}<span class="sr-only"> — Trocar operador por PIN</span>
            </button>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" aria-label="Sair da conta" title="Sair" class="flex h-9 w-9 items-center justify-center rounded-[10px] text-muted-foreground hover:bg-muted hover:text-foreground">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/></svg>
                </button>
            </form>
        </div>
    </div>
</header>

<main class="px-4 pb-[calc(var(--nav-h)+40px)] pt-5 sm:pb-10 lg:px-8 lg:pt-6 lg:pb-8">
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

{{-- Navegação inferior no celular --}}
<nav aria-label="Navegação principal" class="bottomnav-shell fixed inset-x-0 bottom-0 z-50 flex h-[var(--nav-h)] items-stretch border-t border-border bg-card px-2 pb-[env(safe-area-inset-bottom)] sm:hidden">
    <a href="{{ route('pos.index') }}" class="flex flex-1 flex-col items-center justify-center gap-0.5 rounded-[8px] text-[10.5px] font-bold {{ request()->routeIs('pos.*') ? 'text-primary-text' : 'text-muted-foreground' }}">
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M3 9h18"/><path d="M9 21V9"/></svg>
        Vender
    </a>
    <a href="{{ route('cash.index') }}" class="flex flex-1 flex-col items-center justify-center gap-0.5 rounded-[8px] text-[10.5px] font-bold {{ request()->routeIs('cash.*') ? 'text-primary-text' : 'text-muted-foreground' }}">
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="12" x="2" y="6" rx="2"/><path d="M2 10h20M6 15h4"/></svg>
        Caixa
    </a>
    <a href="{{ route('receivables.index') }}" class="flex flex-1 flex-col items-center justify-center gap-0.5 rounded-[8px] text-[10.5px] font-bold {{ request()->routeIs('receivables.*') ? 'text-primary-text' : 'text-muted-foreground' }}">
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/><path d="M9 15l2 2 4-4"/></svg>
        A receber
    </a>
    <a href="{{ route('products.index') }}" class="flex flex-1 flex-col items-center justify-center gap-0.5 rounded-[8px] text-[10.5px] font-bold {{ request()->routeIs('products.*') ? 'text-primary-text' : 'text-muted-foreground' }}">
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 8l-9-5-9 5v8l9 5 9-5z"/><path d="M3 8l9 5 9-5M12 13v8"/></svg>
        Estoque
    </a>
    <a href="{{ route('sales.index') }}" class="flex flex-1 flex-col items-center justify-center gap-0.5 rounded-[8px] text-[10.5px] font-bold {{ request()->routeIs('sales.*', 'receipts.*') ? 'text-primary-text' : 'text-muted-foreground' }}">
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 2h12a1 1 0 0 1 1 1v18l-3.5-2-3.5 2-3.5-2L5 21V3a1 1 0 0 1 1-1z"/><path d="M9 8h6M9 12h6"/></svg>
        Recibos
    </a>
</nav>

{{-- Modal troca rápida de operador por PIN --}}
<div x-show="pinModal" x-transition class="fixed inset-0 z-50 flex items-end justify-center bg-foreground/40 p-4 sm:items-center" style="display:none" @click.self="pinModal = false">
    <div class="w-full max-w-sm rounded-[16px] border border-border bg-card p-6 shadow-float">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-bold tracking-tight">Trocar operador por PIN</h2>
            <button type="button" @click="pinModal = false" class="rounded-[10px] px-2.5 py-1 text-sm font-bold text-muted-foreground hover:bg-muted">Fechar</button>
        </div>
        <p class="mt-1 text-xs text-muted-foreground">Operador atual: <strong>{{ $userName }}</strong> ({{ auth()->user()->roleLabel() }}). Digite outro PIN para assumir o balcão.</p>
        <form method="POST" action="{{ route('operator.pin') }}" class="mt-4 space-y-4">
            @csrf
            <div>
                <label for="operator_pin" class="block text-xs font-bold text-foreground">PIN do operador</label>
                <input id="operator_pin" name="pin" type="password" inputmode="numeric" pattern="[0-9]{4,6}" maxlength="6" required autofocus class="mt-1 h-11 w-full rounded-[10px] border border-input bg-background px-3 text-center font-mono text-lg font-bold tracking-widest">
            </div>
            <button type="submit" class="h-12 w-full rounded-[12px] bg-primary text-sm font-extrabold text-primary-foreground hover:bg-primary-hover">
                Assumir balcão
            </button>
        </form>
    </div>
</div>
@include('partials.confirm-dialog')
</body>
</html>
