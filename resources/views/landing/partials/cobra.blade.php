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
