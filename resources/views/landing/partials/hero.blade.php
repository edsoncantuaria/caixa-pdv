{{-- 01 Vende: a tela de venda é o hero --}}
<section id="vende" data-tape-section class="torn bg-card" style="--tape: var(--color-card)" aria-labelledby="h-vende">
    <div class="px-5 pt-8 pb-12 lg:px-10 lg:pt-16 lg:pb-14">
        <p class="font-mono text-xs text-muted-foreground"><span class="text-primary-text">01</span> · {{ __('landing.hero.kicker') }}</p>
        <div class="mt-5 grid items-start gap-8 xl:grid-cols-[minmax(0,1.55fr)_minmax(0,1fr)] xl:gap-14">
            <h1 id="h-vende" class="text-[2.6rem] leading-[1.04] font-bold tracking-tight sm:text-6xl xl:text-[3.1rem]">{{ __('landing.hero.title_1') }} <span class="block">{{ __('landing.hero.title_2') }}</span></h1>
            <div>
                <p class="max-w-xl text-lg leading-relaxed text-muted-foreground">{{ __('landing.hero.lead') }}</p>
                <div class="mt-6 flex flex-wrap gap-3">
                    <a href="{{ route('register') }}" class="{{ $btnPrimary }}">{{ __('landing.common.register') }}</a>
                    <a href="#cobra" class="{{ $btnGhost }}">{{ __('landing.hero.cta_secondary') }}<x-icon name="arrow-right" class="h-4 w-4" /></a>
                </div>
                <p class="mt-4 max-w-xl text-sm text-muted-foreground">{{ __('landing.hero.note') }}</p>
            </div>
        </div>
    </div>

    <div class="px-5 pb-16 lg:px-10">
        <figure data-reveal="tape-print" class="hero-tape-print is-visible">
            <picture>
                <source media="(max-width: 767px)" srcset="/landing/pdv-mobile.webp" width="780" height="1512">
                <img src="/landing/pdv-desktop.webp" alt="{{ __('landing.hero.img_alt') }}" width="1600" height="1000" fetchpriority="high" decoding="async" class="{{ $shot }} max-w-[300px] md:max-w-none">
            </picture>
            <figcaption class="mt-2 font-mono text-xs text-muted-foreground">{{ __('landing.hero.caption') }} {{ __('landing.common.real_screen') }}</figcaption>
        </figure>

        <div class="mt-12 grid items-start gap-10 lg:grid-cols-[minmax(0,1fr)_240px]">
            <div>
                <ul class="space-y-6">
                    @foreach(__('landing.hero.points') as $p)
                        <li class="grid grid-cols-[48px_minmax(0,1fr)] items-start gap-4">
                            <span class="inline-flex h-8 items-center justify-center rounded-[6px] border border-input font-mono text-xs font-semibold">{{ $p['key'] }}</span>
                            <div>
                                <h2 class="text-base font-bold">{{ $p['title'] }}</h2>
                                <p class="mt-1 text-sm leading-relaxed text-muted-foreground">{{ $p['text'] }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
                <div class="mt-10 max-w-xl border-t border-dashed border-input pt-6">
                    <h2 class="text-xl font-bold tracking-tight">{{ __('landing.hero.mobile_title') }}</h2>
                    <p class="mt-2 text-base leading-relaxed text-muted-foreground">{{ __('landing.hero.mobile_text') }}</p>
                </div>
            </div>
            <img src="/landing/pdv-mobile.webp" alt="{{ __('landing.hero.mobile_alt') }}" width="780" height="1512" loading="lazy" decoding="async" class="{{ $shot }} hidden max-w-[240px] md:block lg:max-w-none">
        </div>
    </div>
</section>
