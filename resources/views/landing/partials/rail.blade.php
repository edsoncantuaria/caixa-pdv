@php
    $sections = ['vende', 'cobra', 'emite', 'fecha', 'estoque', 'conecta', 'limites'];
@endphp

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
