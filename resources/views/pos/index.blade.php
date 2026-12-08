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
    class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_400px]"
>
    {{-- Praça esquerda: busca viva, favoritos e catálogo sempre à vista --}}
    <section class="min-w-0 space-y-4" aria-label="Produtos">
        <h2 class="sr-only">Venda rápida</h2>

        @include('pos.partials.status-header')
        @include('pos.partials.search-box')
        @include('pos.partials.top-sellers')
        @include('pos.partials.category-filter')
        @include('pos.partials.product-grid')
    </section>

    {{-- Praça do total: o número vivo, a sacola INLINE e o Cobrar --}}
    <aside class="min-w-0 xl:sticky xl:top-[78px] xl:self-start" aria-label="Total e sacola">
        @include('pos.partials.cart-panel')
    </aside>

    @include('pos.partials.mobile-bar')
    @include('pos.partials.pay-sheet')
    @include('pos.partials.pix-modal')
    @include('pos.partials.camera-modal')
</div>
@endsection
