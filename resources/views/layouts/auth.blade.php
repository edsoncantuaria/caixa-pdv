@extends('layouts.guest')

{{-- Moldura das telas de acesso: painel de tinta com a fita do dia à esquerda, formulário no papel à direita --}}
@section('content')
<div class="grid min-h-screen bg-background text-foreground lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)]">
    <aside class="relative hidden overflow-hidden bg-rail text-rail-foreground lg:flex lg:flex-col lg:justify-between lg:px-12 lg:py-10" aria-hidden="true">
        <a href="{{ route('landing') }}" class="flex items-center gap-2.5" tabindex="-1">
            <img src="/brand/mark-light.svg" alt="" class="h-9 w-9">
            <span class="text-lg font-bold tracking-tight">Point Of Sale</span>
        </a>

        <div class="mx-auto w-full max-w-[340px]">
            @yield('tape')
        </div>

        <p class="max-w-sm text-sm leading-relaxed text-rail-muted">@yield('aside-note')</p>
    </aside>

    <main class="flex flex-col justify-center px-5 py-10 sm:px-10">
        <div class="mx-auto w-full max-w-[420px]">
            <a href="{{ route('landing') }}" class="mb-10 flex items-center gap-2.5 lg:hidden">
                <img src="/brand/mark-light.svg" alt="" class="h-9 w-9 dark:hidden">
                <img src="/brand/mark-dark.svg" alt="" class="hidden h-9 w-9 dark:block">
                <span class="text-lg font-bold tracking-tight">Point Of Sale</span>
            </a>

            @yield('form')

            <p class="mt-10 text-xs text-muted-foreground">
                Comprovante interno de venda, não é documento fiscal. Por <a href="https://edsondev.com.br" target="_blank" rel="noopener" class="font-semibold text-primary-text underline">edsondev.com.br</a>
            </p>
        </div>
    </main>
</div>
@endsection
