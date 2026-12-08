@extends('layouts.app')

@section('title', 'Caixa do dia · Point Of Sale')

@section('content')
<div class="mx-auto max-w-[1240px] space-y-4">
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

        {{-- O formulário envolve herói, contagem e acordeões: o sheet de
             fechamento submete counted[] e difference_reason juntos --}}
        <form
            method="POST"
            action="{{ route('cash.close') }}"
            class="space-y-4"
            x-data="cashCloseForm({
                exp: @js($expectedMap),
                counted: @js($countedInit),
                hide: @js($hideExpected),
                reason: @js(old('difference_reason', '')),
                registerCode: @js($active->code),
            })"
        >
            @csrf

            @include('cash.partials.hero')
            @include('cash.partials.count-strip')

            {{-- O secundário fica em acordeões, um aberto por vez --}}
            <div class="flex flex-col gap-3 pt-2">
                <details name="fechamento" class="group rounded-[16px] border border-border bg-card shadow-soft">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-2.5 px-[22px] py-4 text-[15.5px] font-extrabold">
                        Resumo do turno
                        <span class="text-xl text-muted-foreground transition-transform rotate-90 group-open:-rotate-90" aria-hidden="true">›</span>
                    </summary>
                    <div class="border-t border-border">
                        @include('cash.partials.summary')
                    </div>
                </details>

                <details name="fechamento" class="group rounded-[16px] border border-border bg-card shadow-soft">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-2.5 px-[22px] py-4 text-[15.5px] font-extrabold">
                        Por forma de pagamento
                        <span class="text-xl text-muted-foreground transition-transform rotate-90 group-open:-rotate-90" aria-hidden="true">›</span>
                    </summary>
                    <div class="border-t border-border">
                        @include('cash.partials.count-table')
                    </div>
                </details>

                <details name="fechamento" class="group rounded-[16px] border border-border bg-card shadow-soft">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-2.5 px-[22px] py-4 text-[15.5px] font-extrabold">
                        Movimentações do turno
                        <span class="text-xl text-muted-foreground transition-transform rotate-90 group-open:-rotate-90" aria-hidden="true">›</span>
                    </summary>
                    <div class="border-t border-border">
                        @include('cash.partials.movement-section')
                    </div>
                </details>

                <details name="fechamento" class="group rounded-[16px] border border-border bg-card shadow-soft">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-2.5 px-[22px] py-4 text-[15.5px] font-extrabold">
                        Histórico de turnos
                        <span class="text-xl text-muted-foreground transition-transform rotate-90 group-open:-rotate-90" aria-hidden="true">›</span>
                    </summary>
                    <div class="border-t border-border">
                        @include('cash.partials.history')
                    </div>
                </details>
            </div>

            @include('cash.partials.close-sheet')
        </form>

        <form id="movement-form" method="POST" action="{{ route('cash.movement') }}" class="hidden">@csrf</form>
    @endif
</div>
@endsection
