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
    $btnPrimary = 'inline-flex h-12 items-center justify-center gap-2 rounded-[8px] bg-primary px-6 text-sm font-semibold text-primary-foreground hover:brightness-95';
    $btnGhost = 'inline-flex h-12 items-center justify-center gap-2 rounded-[8px] border border-input px-5 text-sm font-semibold text-foreground hover:bg-muted';
    $langUrl = $locale === 'en' ? route('landing') : route('landing.en');
@endphp

<a href="#conteudo" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-[8px] focus:bg-foreground focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-background">{{ __('landing.common.skip') }}</a>

<div x-data="landingTape" class="min-h-screen bg-background text-foreground lg:grid lg:grid-cols-[248px_minmax(0,1fr)]">
    @include('landing.partials.rail')

    <div class="min-w-0">
        @include('landing.partials.mobile-header')

        <main id="conteudo">
            @include('landing.partials.hero')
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
    </div>
</div>
@endsection
