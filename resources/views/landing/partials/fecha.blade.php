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
