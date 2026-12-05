{{-- 07 Limites --}}
<section id="limites" data-tape-section class="scroll-mt-4 border-t border-border bg-card px-5 py-20 lg:px-10" aria-labelledby="h-limites">
    <p class="font-mono text-xs text-muted-foreground"><span class="text-primary-text">07</span> · {{ __('landing.nav.limites') }}</p>
    <h2 id="h-limites" class="mt-3 text-3xl leading-tight font-bold tracking-tight sm:text-4xl">{{ __('landing.limites.title') }}</h2>
    <p class="mt-3 text-base text-muted-foreground">{{ __('landing.limites.text') }}</p>

    <div class="mt-8 grid gap-10 xl:grid-cols-[minmax(0,1fr)_300px]">
        <dl class="divide-y divide-dashed divide-input border-y border-dashed border-input">
            @foreach(__('landing.limites.rows') as $r)
                <div class="grid gap-1 py-4 sm:grid-cols-[170px_1fr] sm:gap-6">
                    <dt class="flex items-start gap-2 font-semibold"><x-icon name="x" class="mt-0.5 h-4 w-4 shrink-0 text-destructive" />{{ $r['k'] }}</dt>
                    <dd class="text-sm leading-relaxed text-muted-foreground">{{ $r['v'] }}</dd>
                </div>
            @endforeach
        </dl>
        <div class="self-start rounded-[8px] border border-dashed border-input p-5">
            <h3 class="flex items-center gap-2 text-base font-bold"><x-icon name="check" class="h-5 w-5 text-success" />{{ __('landing.limites.own_title') }}</h3>
            <p class="mt-2 text-sm leading-relaxed text-muted-foreground">{{ __('landing.limites.own_text') }}</p>
        </div>
    </div>
</section>
