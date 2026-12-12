{{-- 01 Vende (v5): frase + UM botão + mini-demo INTERATIVO em duas praças —
     a landing demonstra o produto em vez de descrever --}}
<section id="vende" data-tape-section class="scroll-mt-4 px-5 pt-14 pb-10 lg:px-10 lg:pt-18 lg:pb-12" aria-labelledby="h-vende">
    <div class="grid items-center gap-10 xl:grid-cols-[minmax(0,1.05fr)_minmax(0,0.95fr)]">
        <div>
            <p class="inline-block rounded-[999px] bg-accent px-3 py-1.5 text-xs font-extrabold uppercase tracking-[0.1em] text-primary-text">{{ __('landing.hero.kicker') }}</p>
            <h1 id="h-vende" class="mt-4 text-[clamp(38px,4.6vw,62px)] leading-[1.06] font-extrabold tracking-[-0.032em]">
                {{ __('landing.hero.title_1') }} <span class="block">{{ __('landing.hero.title_2') }}</span>
            </h1>
            <p class="mt-6 max-w-xl text-lg leading-relaxed text-muted-foreground">{{ __('landing.hero.lead') }}</p>
            <a href="{{ route('login') }}" class="mt-7 inline-flex min-h-[60px] min-w-[260px] items-center justify-center rounded-[12px] bg-primary px-[26px] text-[17px] font-extrabold text-primary-foreground hover:bg-primary-hover active:translate-y-px">{{ __('landing.hero.cta_cash') }}</a>
            <p class="mt-4 max-w-xl text-sm text-muted-foreground">{{ __('landing.hero.note') }}</p>
        </div>

        {{-- Demo de verdade: toque nos chips e o total sobe, com a contagem e o filete do v5 --}}
        <div x-data="landingDemo" class="rounded-[16px] border border-border bg-card p-6 pb-5 shadow-soft" data-testid="demo-card">
            <span class="total-label">{{ __('landing.demo.title') }}</span>
            <div class="total-wrap mt-2">
                <div class="value text-[clamp(44px,4.5vw,64px)]" data-testid="demo-total" x-effect="window.setLiveTotal($el, totalCents)"><small>R$</small>0,00</div>
                <i class="fillet" aria-hidden="true"></i>
            </div>
            <div class="mt-4 flex flex-col gap-2">
                @foreach(__('landing.demo.chips') as $chip)
                    <button type="button" @click="add({{ $chip['id'] }})" data-testid="demo-chip-{{ $chip['id'] }}" class="flex min-h-[52px] items-center gap-2.5 rounded-[12px] border border-border bg-card px-3.5 py-2 text-left text-[14.5px] font-bold transition hover:border-accent-line hover:bg-accent active:scale-[0.985]">
                        <span class="flex h-6 min-w-6 place-items-center justify-center rounded-full bg-primary px-1.5 text-xs font-extrabold text-primary-foreground" :class="qty({{ $chip['id'] }}) > 0 ? 'grid badge-in' : 'hidden'" aria-hidden="true" x-text="qty({{ $chip['id'] }}) + '×'"></span>
                        {{ $chip['name'] }}
                        <span class="ml-auto text-[15px] font-extrabold">{{ $chip['price'] }}</span>
                    </button>
                @endforeach
            </div>
            <p class="mt-3.5 flex items-center gap-2.5 text-[12.5px] text-muted-foreground">
                {{ __('landing.demo.foot') }}
                <button type="button" @click="reset()" data-testid="demo-reset" class="bg-none border-0 p-1 font-bold text-muted-foreground underline underline-offset-[3px] hover:text-foreground">{{ __('landing.demo.reset') }}</button>
            </p>
        </div>
    </div>

    {{-- A tela real abaixo do demo: o visitante vê o sistema de verdade --}}
    <figure data-reveal="tape-print" class="is-visible mt-12">
        <picture>
            <img src="/landing/pdv-desktop.webp" alt="{{ __('landing.hero.img_alt') }}" width="1600" height="1000" loading="lazy" decoding="async" class="{{ $shot }} max-w-[300px] md:max-w-none">
        </picture>
        <figcaption class="mt-2 font-mono text-xs text-muted-foreground">{{ __('landing.hero.caption') }} {{ __('landing.common.real_screen') }}</figcaption>
    </figure>
</section>
