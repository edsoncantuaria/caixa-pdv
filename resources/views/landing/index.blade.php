@extends('layouts.guest')

@section('title', __('landing.meta.title'))
@section('description', __('landing.meta.description'))

@push('head')
    <link rel="canonical" href="{{ $locale === 'en' ? route('landing.en') : route('landing') }}">
    <link rel="alternate" hreflang="pt-BR" href="{{ route('landing') }}">
    <link rel="alternate" hreflang="en" href="{{ route('landing.en') }}">
    <link rel="alternate" hreflang="x-default" href="{{ route('landing') }}">
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ __('landing.meta.title') }}">
    <meta property="og:description" content="{{ __('landing.meta.description') }}">
    <meta property="og:image" content="{{ url('/brand/og.png') }}">
    <meta property="og:locale" content="{{ $locale === 'en' ? 'en_US' : 'pt_BR' }}">
@endpush

@section('content')
@php
    $shot = 'shot block h-auto w-full rounded-[12px] border border-border bg-card shadow-soft';
    $btnPrimary = 'inline-flex h-12 items-center justify-center gap-2 rounded-[12px] bg-primary px-6 text-sm font-extrabold text-primary-foreground hover:bg-primary-hover';
    $btnGhost = 'inline-flex h-12 items-center justify-center gap-2 rounded-[12px] border border-input px-5 text-sm font-bold text-foreground hover:bg-muted';
    $langUrl = $locale === 'en' ? route('landing') : route('landing.en');
@endphp

<a href="#conteudo" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-[8px] focus:bg-foreground focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-background">{{ __('landing.common.skip') }}</a>

{{-- Barra do topo (v4): marca à esquerda, ações à direita --}}
<header class="sticky top-0 z-40 border-b border-border bg-background/90 backdrop-blur-md">
    <div class="flex h-[62px] items-center gap-4 px-5 lg:px-10">
        <a href="{{ $locale === 'en' ? route('landing.en') : route('landing') }}" class="flex items-center gap-2.5 font-extrabold tracking-tight">
            <img src="/brand/mark-dark.svg" alt="" width="36" height="36" class="h-9 w-9 rounded-[8px] dark:hidden">
            <img src="/brand/mark-light.svg" alt="" width="36" height="36" class="hidden h-9 w-9 rounded-[8px] dark:block">
            <span class="text-[17px]">Point Of Sale</span>
            <span class="hidden text-xs font-semibold tracking-[0.08em] text-muted-foreground sm:inline">P.O.S.</span>
        </a>

        <nav aria-label="{{ __('landing.common.nav_label') }}" class="ml-auto flex items-center gap-0.5">
            <a href="#como" class="hidden rounded-[8px] px-3 py-2 text-sm font-bold text-muted-foreground hover:bg-muted hover:text-foreground sm:block">{{ __('landing.quick.como') }}</a>
            <a href="#planos" class="hidden rounded-[8px] px-3 py-2 text-sm font-bold text-muted-foreground hover:bg-muted hover:text-foreground sm:block">{{ __('landing.quick.planos') }}</a>
            <a href="{{ $langUrl }}" hreflang="{{ $locale === 'en' ? 'pt-BR' : 'en' }}" lang="{{ $locale === 'en' ? 'pt-BR' : 'en' }}" aria-label="{{ __('landing.common.lang_label') }}" class="inline-flex h-11 items-center gap-1.5 rounded-[8px] px-2.5 text-sm font-bold text-muted-foreground hover:bg-muted hover:text-foreground">
                <x-icon name="globe" class="h-4 w-4" />{{ __('landing.common.lang_code') }}
            </a>
            <button type="button" onclick="window.posTheme.toggle()" aria-label="{{ __('landing.common.theme') }}" class="inline-flex h-10 w-10 items-center justify-center rounded-[8px] text-muted-foreground hover:bg-muted hover:text-foreground">
                <x-icon name="moon" class="h-5 w-5 icon-moon" /><x-icon name="sun" class="h-5 w-5 icon-sun" />
            </button>
            <a href="{{ route('login') }}" class="hidden h-11 items-center rounded-[8px] px-2.5 text-sm font-bold hover:bg-muted sm:inline-flex">{{ __('landing.common.login') }}</a>
            <a href="{{ route('register') }}" class="inline-flex h-11 items-center rounded-[12px] bg-primary px-3.5 text-sm font-extrabold text-primary-foreground hover:bg-primary-hover">{{ __('landing.common.register_short') }}</a>
        </nav>
    </div>
</header>

<main id="conteudo">
    @include('landing.partials.hero')
    @include('landing.partials.quick')
    @include('landing.partials.como')
    @include('landing.partials.cobra')
    @include('landing.partials.emite')
    @include('landing.partials.fecha')
    @include('landing.partials.estoque')
    @include('landing.partials.conecta')
    @include('landing.partials.limites')
    @include('landing.partials.planos')
    @include('landing.partials.cta')
</main>

@include('landing.partials.footer')
@endsection
