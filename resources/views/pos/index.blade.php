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
    <div class="min-w-0 space-y-5">
        <h2 class="sr-only">Venda rápida</h2>

        @include('pos.partials.status-header')
        @include('pos.partials.search-box')
        @include('pos.partials.last-sale-banner')
        @include('pos.partials.top-sellers')
        @include('pos.partials.category-filter')
        @include('pos.partials.product-grid')
    </div>

    @include('pos.partials.cart-sidebar')
    @include('pos.partials.mobile-cart')
    @include('pos.partials.tender-modal')
    @include('pos.partials.pix-modal')
    @include('pos.partials.camera-modal')
</div>
@endsection
