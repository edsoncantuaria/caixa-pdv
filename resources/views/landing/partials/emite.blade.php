{{-- 03 Emite --}}
<section id="emite" data-tape-section class="scroll-mt-4 border-y border-border bg-secondary px-5 py-20 lg:px-10" aria-labelledby="h-emite">
    <div class="grid items-center gap-10 md:grid-cols-[minmax(0,320px)_minmax(0,1fr)] lg:gap-16">
        <img src="/landing/recibo-termico.webp" alt="{{ __('landing.emite.img_alt') }}" width="640" height="646" loading="lazy" decoding="async" class="{{ $shot }} max-w-[320px]">
        <div>
            <p class="font-mono text-xs text-muted-foreground"><span class="text-primary-text">03</span> · {{ __('landing.nav.emite') }}</p>
            <h2 id="h-emite" class="mt-3 max-w-xl text-3xl leading-tight font-bold tracking-tight sm:text-4xl">{{ __('landing.emite.title') }}</h2>
            <p class="mt-4 text-base leading-relaxed text-muted-foreground">{{ __('landing.emite.text') }}</p>
            <ul class="mt-6 space-y-3">
                @foreach(__('landing.emite.list') as $item)
                    <li class="flex items-start gap-3 text-base">
                        <x-icon name="check" class="mt-0.5 h-5 w-5 shrink-0 text-success" />
                        <span>{{ $item }}</span>
                    </li>
                @endforeach
            </ul>
            <div class="mt-8 flex max-w-xl items-start gap-3 rounded-[8px] border border-dashed border-input bg-card p-4">
                <x-icon name="info" class="mt-0.5 h-5 w-5 shrink-0 text-info" />
                <p class="text-sm leading-relaxed"><strong>{{ __('landing.emite.notice_title') }}.</strong> <span class="text-muted-foreground">{{ __('landing.emite.notice_text') }}</span></p>
            </div>
        </div>
    </div>
</section>
