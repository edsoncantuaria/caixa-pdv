@extends('layouts.app')

@section('title', 'Caixa do dia · Point Of Sale')

@section('content')
<div class="space-y-6">
    @include('cash.partials.header')

    @if(! $active)
        @include('cash.partials.open-form')
    @else
        @php
            $hideExpected = $active->blind_close && ! auth()->user()->isManagerOrAbove();
            $expectedMap = [];
            $countedInit = [];
            foreach ($paymentMethods as $key => $label) {
                $expectedMap[$key] = (int) ($summary['expected_by_method'][$key] ?? 0);
                $countedInit[$key] = old('counted.'.$key, $hideExpected ? '0,00' : number_format($expectedMap[$key] / 100, 2, ',', ''));
            }
        @endphp

        @include('cash.partials.summary')
        @include('cash.partials.close-form')
    @endif

    @include('cash.partials.history')
</div>
@endsection
