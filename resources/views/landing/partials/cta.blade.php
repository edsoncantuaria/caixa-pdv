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
