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
