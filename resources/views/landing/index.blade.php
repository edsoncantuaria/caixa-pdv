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
    $sections = ['vende', 'cobra', 'emite', 'fecha', 'estoque', 'conecta', 'limites'];
    $shot = 'shot block h-auto w-full rounded-[12px] border border-border bg-card shadow-soft';
    $btnPrimary = 'inline-flex h-12 items-center justify-center gap-2 rounded-[8px] bg-primary px-6 text-sm font-semibold text-primary-foreground hover:brightness-95';
    $btnGhost = 'inline-flex h-12 items-center justify-center gap-2 rounded-[8px] border border-input px-5 text-sm font-semibold text-foreground hover:bg-muted';
    $langUrl = $locale === 'en' ? route('landing') : route('landing.en');
@endphp

<a href="#conteudo" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-[8px] focus:bg-foreground focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-background">{{ __('landing.common.skip') }}</a>

<div x-data="landingTape" class="min-h-screen bg-background text-foreground lg:grid lg:grid-cols-[248px_minmax(0,1fr)]">

    {{-- Fita lateral: índice das seções, com perfuração. Vira cabeçalho enxuto no celular --}}
    <aside class="hidden lg:block">
        <div class="tape-rail sticky top-0 flex h-screen flex-col overflow-y-auto border-r border-border py-6 pr-8 pl-6">
            <a href="{{ $locale === 'en' ? route('landing.en') : route('landing') }}" aria-label="{{ __('landing.common.home') }}" class="flex items-center gap-2.5">
                <img src="/brand/mark-dark.svg" alt="" width="40" height="40" class="h-10 w-10 rounded-[10px]">
                <span class="text-base leading-tight font-bold tracking-tight">Point Of<br>Sale</span>
            </a>

            <nav aria-label="{{ __('landing.common.nav_label') }}" class="mt-8 font-mono text-[13px]">
                <p class="text-muted-foreground">{{ __('landing.common.rail_title') }}</p>
                <div class="my-2 border-t border-dashed border-input"></div>
                <ol>
                    @foreach($sections as $i => $id)
                        <li>
                            <a href="#{{ $id }}"
                               :aria-current="current === '{{ $id }}' ? 'location' : null"
                               :class="current === '{{ $id }}' ? 'font-bold text-foreground' : 'text-muted-foreground hover:text-foreground'"
                               class="flex items-baseline gap-2 py-2 transition-colors">
                                <span>{{ __('landing.nav.'.$id) }}</span>
                                <span aria-hidden="true" :class="current === '{{ $id }}' ? 'border-primary' : 'border-input'" class="min-w-4 flex-1 border-b border-dotted"></span>
                                <span :class="current === '{{ $id }}' ? 'text-primary-text' : ''" class="tabular-nums">{{ sprintf('%02d', $i + 1) }}</span>
                            </a>
                        </li>
                    @endforeach
                </ol>
                <div class="my-2 border-t border-dashed border-input"></div>
            </nav>

            <div class="mt-auto space-y-3 pt-6">
                <a href="{{ route('register') }}" class="{{ $btnPrimary }} w-full">{{ __('landing.common.register') }}</a>
                <a href="{{ route('login') }}" class="{{ $btnGhost }} w-full">{{ __('landing.common.login') }}</a>
                <div class="flex items-center justify-between pt-1">
                    <a href="{{ $langUrl }}" hreflang="{{ $locale === 'en' ? 'pt-BR' : 'en' }}" lang="{{ $locale === 'en' ? 'pt-BR' : 'en' }}" aria-label="{{ __('landing.common.lang_label') }}" class="inline-flex h-10 items-center gap-1.5 rounded-[8px] px-2 text-sm font-semibold text-muted-foreground hover:bg-muted hover:text-foreground">
                        <x-icon name="globe" class="h-4 w-4" />{{ __('landing.common.lang_code') }}
                    </a>
                    <button type="button" onclick="window.posTheme.toggle()" aria-label="{{ __('landing.common.theme') }}" class="inline-flex h-10 w-10 items-center justify-center rounded-[8px] text-muted-foreground hover:bg-muted hover:text-foreground">
                        <x-icon name="moon" class="h-5 w-5 icon-moon" /><x-icon name="sun" class="h-5 w-5 icon-sun" />
                    </button>
                </div>
            </div>
        </div>
    </aside>

    <div class="min-w-0">
        {{-- Cabeçalho do celular e do tablet --}}
        <header class="flex h-16 items-center justify-between gap-2 px-5 lg:hidden">
            <a href="{{ $locale === 'en' ? route('landing.en') : route('landing') }}" aria-label="{{ __('landing.common.home') }}" class="flex shrink-0 items-center gap-2.5">
                <img src="/brand/mark-dark.svg" alt="" width="36" height="36" class="h-9 w-9 rounded-[8px]">
                <span class="hidden text-base font-bold tracking-tight sm:inline">Point Of Sale</span>
            </a>
            <div class="flex items-center gap-0.5">
                <a href="{{ $langUrl }}" hreflang="{{ $locale === 'en' ? 'pt-BR' : 'en' }}" lang="{{ $locale === 'en' ? 'pt-BR' : 'en' }}" aria-label="{{ __('landing.common.lang_label') }}" class="inline-flex h-11 items-center gap-1 rounded-[8px] px-2 text-sm font-semibold text-muted-foreground hover:bg-muted">
                    <x-icon name="globe" class="h-4 w-4" />{{ __('landing.common.lang_code') }}
                </a>
                <button type="button" onclick="window.posTheme.toggle()" aria-label="{{ __('landing.common.theme') }}" class="inline-flex h-11 w-11 items-center justify-center rounded-[8px] text-muted-foreground hover:bg-muted">
                    <x-icon name="moon" class="h-5 w-5 icon-moon" /><x-icon name="sun" class="h-5 w-5 icon-sun" />
                </button>
                <a href="{{ route('login') }}" class="inline-flex h-11 items-center rounded-[8px] px-2.5 text-sm font-semibold hover:bg-muted">{{ __('landing.common.login') }}</a>
                <a href="{{ route('register') }}" class="inline-flex h-11 items-center rounded-[8px] bg-primary px-3.5 text-sm font-semibold text-primary-foreground hover:brightness-95">{{ __('landing.common.register_short') }}</a>
            </div>
        </header>

        <main id="conteudo">

            {{-- 01 Vende: a tela de venda é o hero --}}
            <section id="vende" data-tape-section class="torn bg-card" style="--tape: var(--color-card)" aria-labelledby="h-vende">
                <div class="px-5 pt-8 pb-12 lg:px-10 lg:pt-16 lg:pb-14">
                    <p class="font-mono text-xs text-muted-foreground"><span class="text-primary-text">01</span> · {{ __('landing.hero.kicker') }}</p>
                    <div class="mt-5 grid items-start gap-8 xl:grid-cols-[minmax(0,1.55fr)_minmax(0,1fr)] xl:gap-14">
                        <h1 id="h-vende" class="text-[2.6rem] leading-[1.04] font-bold tracking-tight sm:text-6xl xl:text-[3.1rem]">{{ __('landing.hero.title_1') }} <span class="block">{{ __('landing.hero.title_2') }}</span></h1>
                        <div>
                            <p class="max-w-xl text-lg leading-relaxed text-muted-foreground">{{ __('landing.hero.lead') }}</p>
                            <div class="mt-6 flex flex-wrap gap-3">
                                <a href="{{ route('register') }}" class="{{ $btnPrimary }}">{{ __('landing.common.register') }}</a>
                                <a href="#cobra" class="{{ $btnGhost }}">{{ __('landing.hero.cta_secondary') }}<x-icon name="arrow-right" class="h-4 w-4" /></a>
                            </div>
                            <p class="mt-4 max-w-xl text-sm text-muted-foreground">{{ __('landing.hero.note') }}</p>
                        </div>
                    </div>
                </div>

                <div class="px-5 pb-16 lg:px-10">
                    <figure data-reveal="tape-print" class="hero-tape-print is-visible">
                        <picture>
                            <source media="(max-width: 767px)" srcset="/landing/pdv-mobile.webp" width="780" height="1512">
                            <img src="/landing/pdv-desktop.webp" alt="{{ __('landing.hero.img_alt') }}" width="1600" height="1000" fetchpriority="high" decoding="async" class="{{ $shot }} max-w-[300px] md:max-w-none">
                        </picture>
                        <figcaption class="mt-2 font-mono text-xs text-muted-foreground">{{ __('landing.hero.caption') }} {{ __('landing.common.real_screen') }}</figcaption>
                    </figure>

                    <div class="mt-12 grid items-start gap-10 lg:grid-cols-[minmax(0,1fr)_240px]">
                        <div>
                            <ul class="space-y-6">
                                @foreach(__('landing.hero.points') as $p)
                                    <li class="grid grid-cols-[48px_minmax(0,1fr)] items-start gap-4">
                                        <span class="inline-flex h-8 items-center justify-center rounded-[6px] border border-input font-mono text-xs font-semibold">{{ $p['key'] }}</span>
                                        <div>
                                            <h2 class="text-base font-bold">{{ $p['title'] }}</h2>
                                            <p class="mt-1 text-sm leading-relaxed text-muted-foreground">{{ $p['text'] }}</p>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                            <div class="mt-10 max-w-xl border-t border-dashed border-input pt-6">
                                <h2 class="text-xl font-bold tracking-tight">{{ __('landing.hero.mobile_title') }}</h2>
                                <p class="mt-2 text-base leading-relaxed text-muted-foreground">{{ __('landing.hero.mobile_text') }}</p>
                            </div>
                        </div>
                        <img src="/landing/pdv-mobile.webp" alt="{{ __('landing.hero.mobile_alt') }}" width="780" height="1512" loading="lazy" decoding="async" class="{{ $shot }} hidden max-w-[240px] md:block lg:max-w-none">
                    </div>
                </div>
            </section>

            {{-- 02 Cobra --}}
            <section id="cobra" data-tape-section class="scroll-mt-4 px-5 py-20 lg:px-10" aria-labelledby="h-cobra">
                <p class="font-mono text-xs text-muted-foreground"><span class="text-primary-text">02</span> · {{ __('landing.nav.cobra') }}</p>
                <h2 id="h-cobra" class="mt-3 max-w-2xl text-3xl leading-tight font-bold tracking-tight sm:text-4xl">{{ __('landing.cobra.title') }}</h2>
                <p class="mt-4 max-w-2xl text-base leading-relaxed text-muted-foreground">{{ __('landing.cobra.text') }}</p>

                <div class="mt-10 grid items-start gap-8 lg:grid-cols-[minmax(0,1fr)_260px]">
                    <img src="/landing/cobranca.webp" alt="{{ __('landing.cobra.img_alt') }}" width="1120" height="768" loading="lazy" decoding="async" class="{{ $shot }} hidden md:block">
                    <div>
                        <img src="/landing/pix-qr.webp" alt="{{ __('landing.cobra.pix_alt') }}" width="480" height="675" loading="lazy" decoding="async" class="{{ $shot }} max-w-[260px]">
                        <h3 class="mt-4 text-base font-bold">{{ __('landing.cobra.pix_title') }}</h3>
                        <p class="mt-1 text-sm leading-relaxed text-muted-foreground">{{ __('landing.cobra.pix_text') }}</p>
                    </div>
                </div>
            </section>

            {{-- 03 Emite --}}
            <section id="emite" data-tape-section class="scroll-mt-4 border-y border-border bg-secondary px-5 py-20 lg:px-10" aria-labelledby="h-emite">
                <div class="grid items-center gap-10 md:grid-cols-[minmax(0,320px)_minmax(0,1fr)] lg:gap-16">
                    <img src="/landing/recibo-termico.webp" alt="{{ __('landing.emite.img_alt') }}" width="640" height="646" loading="lazy" decoding="async" class="{{ $shot }} max-w-[320px]">
                    <div>
                        <p class="font-mono text-xs text-muted-foreground"><span class="text-primary-text">03</span> · {{ __('landing.nav.emite') }}</p>
                        <h2 id="h-emite" class="mt-3 max-w-xl text-3xl leading-tight font-bold tracking-tight sm:text-4xl">{{ __('landing.emite.title') }}</h2>
                        <p class="mt-4 text-base leading-relaxed text-muted-foreground">{{ __('landing.emite.text') }}</p>
                        <ul class="mt-6 space-y-3">
                            @foreach(__('landing.emite.list') as $item)
                                <li class="flex items-start gap-3 text-base">
                                    <x-icon name="check" class="mt-0.5 h-5 w-5 shrink-0 text-success" />
                                    <span>{{ $item }}</span>
                                </li>
                            @endforeach
                        </ul>
                        <div class="mt-8 flex max-w-xl items-start gap-3 rounded-[8px] border border-dashed border-input bg-card p-4">
                            <x-icon name="info" class="mt-0.5 h-5 w-5 shrink-0 text-info" />
                            <p class="text-sm leading-relaxed"><strong>{{ __('landing.emite.notice_title') }}.</strong> <span class="text-muted-foreground">{{ __('landing.emite.notice_text') }}</span></p>
                        </div>
                    </div>
                </div>
            </section>

            {{-- 04 Fecha: conferência e fita de fechamento --}}
            <section id="fecha" data-tape-section class="scroll-mt-4 px-5 py-20 lg:px-10" aria-labelledby="h-fecha">
                <p class="font-mono text-xs text-muted-foreground"><span class="text-primary-text">04</span> · {{ __('landing.nav.fecha') }}</p>
                <h2 id="h-fecha" class="mt-3 max-w-2xl text-3xl leading-tight font-bold tracking-tight sm:text-4xl">{{ __('landing.fecha.title') }}</h2>
                <p class="mt-4 max-w-2xl text-base leading-relaxed text-muted-foreground">{{ __('landing.fecha.text') }}</p>

                <ol class="mt-10 grid gap-6 border-y border-dashed border-input py-6 sm:grid-cols-2 xl:grid-cols-4">
                    @foreach(__('landing.fecha.steps') as $i => $s)
                        <li class="flex gap-3">
                            <span class="font-mono text-sm font-semibold text-primary-text tabular-nums">{{ sprintf('%02d', $i + 1) }}</span>
                            <div>
                                <h3 class="text-base font-bold">{{ $s['title'] }}</h3>
                                <p class="mt-1 text-sm leading-relaxed text-muted-foreground">{{ $s['text'] }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>

                <div class="mt-10 grid items-start gap-8 lg:grid-cols-[minmax(0,1fr)_300px]">
                    <img src="/landing/caixa-conferencia.webp" alt="{{ __('landing.fecha.conf_alt') }}" width="935" height="740" loading="lazy" decoding="async" class="{{ $shot }} hidden md:block">
                    <div class="lg:mt-16">
                        <img src="/landing/caixa-fita.webp" alt="{{ __('landing.fecha.tape_alt') }}" width="477" height="750" loading="lazy" decoding="async" class="{{ $shot }} max-w-[300px]">
                        <p class="mt-3 font-mono text-xs text-muted-foreground">{{ __('landing.fecha.example') }}</p>
                    </div>
                </div>
            </section>

            {{-- 05 Estoque --}}
            <section id="estoque" data-tape-section class="scroll-mt-4 border-y border-border bg-secondary px-5 py-20 lg:px-10" aria-labelledby="h-estoque">
                <p class="font-mono text-xs text-muted-foreground"><span class="text-primary-text">05</span> · {{ __('landing.nav.estoque') }}</p>
                <h2 id="h-estoque" class="mt-3 max-w-2xl text-3xl leading-tight font-bold tracking-tight sm:text-4xl">{{ __('landing.estoque.title') }}</h2>
                <p class="mt-4 max-w-2xl text-base leading-relaxed text-muted-foreground">{{ __('landing.estoque.text') }}</p>

                <img src="/landing/estoque.webp" alt="{{ __('landing.estoque.img_alt') }}" width="1495" height="525" loading="lazy" decoding="async" class="{{ $shot }} hidden md:block mt-10">

                <div class="mt-10 grid items-center gap-8 md:grid-cols-[minmax(0,240px)_minmax(0,1fr)]">
                    <img src="/landing/estoque-entrada.webp" alt="{{ __('landing.estoque.adjust_alt') }}" width="540" height="540" loading="lazy" decoding="async" class="{{ $shot }} max-w-[240px]">
                    <div class="max-w-xl">
                        <h3 class="text-xl font-bold tracking-tight">{{ __('landing.estoque.adjust_title') }}</h3>
                        <p class="mt-2 text-base leading-relaxed text-muted-foreground">{{ __('landing.estoque.adjust_text') }}</p>
                    </div>
                </div>
            </section>

            {{-- 06 Conecta --}}
            <section id="conecta" data-tape-section class="scroll-mt-4 px-5 py-20 lg:px-10" aria-labelledby="h-conecta">
                <div class="grid gap-10 xl:grid-cols-2">
                    <div>
                        <p class="font-mono text-xs text-muted-foreground"><span class="text-primary-text">06</span> · {{ __('landing.nav.conecta') }}</p>
                        <h2 id="h-conecta" class="mt-3 text-3xl leading-tight font-bold tracking-tight sm:text-4xl">{{ __('landing.conecta.title') }}</h2>
                        <p class="mt-4 text-base leading-relaxed text-muted-foreground">{{ __('landing.conecta.text') }}</p>
                        <dl class="mt-8 divide-y divide-border border-y border-border text-sm">
                            @foreach(__('landing.conecta.rows') as $r)
                                <div class="grid gap-1 py-3 sm:grid-cols-[120px_1fr] sm:gap-4">
                                    <dt class="font-semibold">{{ $r['k'] }}</dt>
                                    <dd class="text-muted-foreground">{{ $r['v'] }}</dd>
                                </div>
                            @endforeach
                        </dl>
                        <div class="mt-6 flex flex-wrap gap-3">
                            <a href="{{ route('api.docs') }}" class="inline-flex h-11 items-center rounded-[8px] bg-foreground px-5 text-sm font-semibold text-background hover:opacity-90">{{ __('landing.conecta.docs') }}</a>
                            <a href="{{ route('api.v1.openapi') }}" class="inline-flex h-11 items-center rounded-[8px] border border-input px-4 font-mono text-sm font-semibold hover:bg-muted">openapi.json</a>
                        </div>
                    </div>

                    <div class="min-w-0 self-start overflow-hidden rounded-[12px] bg-rail text-rail-foreground shadow-soft">
                        <div class="flex items-center justify-between gap-3 border-b border-rail-border px-4 py-2.5 font-mono text-xs text-rail-muted">
                            <span>POST /api/v1/sales</span><span>application/json</span>
                        </div>
                        <pre class="overflow-x-auto p-5 font-mono text-[12.5px] leading-6" tabindex="0"><span class="text-rail-muted">Authorization: Bearer pos_live_…
Idempotency-Key: 9b4e2f10-3a2c-4f11</span>

{
  "items": [{ "product_id": 1, "qty": 2 }],
  "payments": [
    { "method": "pix",  "amount_cents": 1000 },
    { "method": "cash", "amount_cents": 300 }
  ]
}</pre>
                        <div class="border-t border-rail-border px-4 py-2.5 font-mono text-xs text-rail-muted">{{ __('landing.conecta.webhook_label') }}: sha256=…</div>
                        <pre class="overflow-x-auto px-5 pb-5 font-mono text-[12.5px] leading-6" tabindex="0">{
  "id": "…",
  "event": "sale.created",
  "occurred_at": "…",
  "data": { "code": "000123", "total_cents": 1300, … }
}</pre>
                    </div>
                </div>
            </section>

            {{-- 07 Limites --}}
            <section id="limites" data-tape-section class="scroll-mt-4 border-t border-border bg-card px-5 py-20 lg:px-10" aria-labelledby="h-limites">
                <p class="font-mono text-xs text-muted-foreground"><span class="text-primary-text">07</span> · {{ __('landing.nav.limites') }}</p>
                <h2 id="h-limites" class="mt-3 text-3xl leading-tight font-bold tracking-tight sm:text-4xl">{{ __('landing.limites.title') }}</h2>
                <p class="mt-3 text-base text-muted-foreground">{{ __('landing.limites.text') }}</p>

                <div class="mt-8 grid gap-10 xl:grid-cols-[minmax(0,1fr)_300px]">
                    <dl class="divide-y divide-dashed divide-input border-y border-dashed border-input">
                        @foreach(__('landing.limites.rows') as $r)
                            <div class="grid gap-1 py-4 sm:grid-cols-[170px_1fr] sm:gap-6">
                                <dt class="flex items-start gap-2 font-semibold"><x-icon name="x" class="mt-0.5 h-4 w-4 shrink-0 text-destructive" />{{ $r['k'] }}</dt>
                                <dd class="text-sm leading-relaxed text-muted-foreground">{{ $r['v'] }}</dd>
                            </div>
                        @endforeach
                    </dl>
                    <div class="self-start rounded-[8px] border border-dashed border-input p-5">
                        <h3 class="flex items-center gap-2 text-base font-bold"><x-icon name="check" class="h-5 w-5 text-success" />{{ __('landing.limites.own_title') }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-muted-foreground">{{ __('landing.limites.own_text') }}</p>
                    </div>
                </div>
            </section>

            {{-- Planos / como contratar (sem preço inventado) --}}
            <section class="px-5 py-16 lg:px-10" aria-labelledby="h-planos">
                <div class="mx-auto max-w-3xl rounded-[12px] border border-border bg-card p-8">
                    <p class="font-mono text-xs text-muted-foreground"><span class="text-primary-text">08</span> · {{ __('landing.planos.title') }}</p>
                    <h2 id="h-planos" class="mt-3 text-2xl font-bold tracking-tight sm:text-3xl">{{ __('landing.planos.title') }}</h2>
                    <p class="mt-3 max-w-2xl text-base leading-relaxed text-muted-foreground">{{ __('landing.planos.text') }}</p>
                    <div class="mt-6 flex flex-wrap gap-3">
                        <a href="https://edsondev.com.br" target="_blank" rel="noopener" class="{{ $btnPrimary }}">{{ __('landing.planos.primary') }}</a>
                        <a href="{{ route('register') }}" class="{{ $btnGhost }}">{{ __('landing.planos.secondary') }}</a>
                    </div>
                    <p class="mt-4 text-xs text-muted-foreground">{{ __('landing.planos.note') }}</p>
                </div>
            </section>

            {{-- Fechamento: o cupom da primeira venda --}}
            <section class="px-5 py-20 lg:px-10" aria-labelledby="h-cta">
                <div style="--tape: var(--color-card)" class="tape mx-auto max-w-md px-6 pt-6 pb-8 font-mono text-[13px] leading-6 shadow-soft">
                    <h2 id="h-cta" class="text-center text-base font-bold">{{ __('landing.cta.title') }}</h2>
                    <div class="my-3 border-t border-dashed border-input"></div>
                    @foreach(__('landing.cta.lines') as $l)
                        <div class="flex items-baseline justify-between gap-4"><span class="text-muted-foreground">{{ $l['k'] }}</span><span class="text-right">{{ $l['v'] }}</span></div>
                    @endforeach
                    <div class="my-3 border-t border-dashed border-input"></div>
                    <div class="flex items-baseline justify-between text-base font-bold"><span>{{ __('landing.cta.total_k') }}</span><span class="text-primary-text">{{ __('landing.cta.total_v') }}</span></div>
                    <a href="{{ route('register') }}" class="{{ $btnPrimary }} mt-6 w-full font-sans">{{ __('landing.common.register') }}</a>
                    <p class="mt-3 text-center font-sans text-xs text-muted-foreground">{{ __('landing.cta.note') }}</p>
                </div>
            </section>
        </main>

        <footer class="border-t border-border px-5 py-8 text-sm text-muted-foreground lg:px-10">
            <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                <p><strong class="text-foreground">Point Of Sale (P.O.S.)</strong> · {{ __('landing.footer.license') }} {{ __('landing.footer.text') }}</p>
                <p class="flex items-center gap-4">
                    <a href="{{ route('api.docs') }}" class="underline hover:text-foreground">API v1</a>
                    <span>{{ __('landing.footer.by') }} <a href="https://edsondev.com.br" target="_blank" rel="noopener" class="font-semibold text-foreground underline">edsondev.com.br</a></span>
                </p>
            </div>
        </footer>
    </div>
</div>
@endsection
