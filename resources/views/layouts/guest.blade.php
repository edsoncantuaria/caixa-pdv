<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="@yield('description', 'Point Of Sale (P.O.S.): PDV em Laravel com abertura e fechamento de caixa, estoque simples, recibo térmico e PDF, Pix BR Code e API plugável.')">
    <meta name="theme-color" content="#14110D">
    <title>@yield('title', 'Point Of Sale · P.O.S.')</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="manifest" href="/manifest.webmanifest">
    @stack('head')
    <script>
        if (localStorage.getItem('pos_theme') === 'dark' || (!localStorage.getItem('pos_theme') && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        }
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-background text-foreground antialiased">
    @if(session('toast'))
        <div class="fixed top-4 left-1/2 z-50 -translate-x-1/2 rounded-[32px] border border-border bg-card px-5 py-3 text-sm font-semibold text-foreground shadow-lg" role="status">
            {{ session('toast') }}
        </div>
    @endif

    @yield('content')
</body>
</html>
