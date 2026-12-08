{{-- Planos / como contratar (sem preço inventado) --}}
<section id="planos" class="px-5 py-16 lg:px-10" aria-labelledby="h-planos">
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
