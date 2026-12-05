{{-- Cabeçalho do celular e do tablet --}}
<header class="flex h-16 items-center justify-between gap-2 px-5 lg:hidden">
    <a href="{{ $locale === 'en' ? route('landing.en') : route('landing') }}" aria-label="{{ __('landing.common.home') }}" class="flex shrink-0 items-center gap-2.5">
        <img src="/brand/mark-dark.svg" alt="" width="36" height="36" class="h-9 w-9 rounded-[8px]">
        <span class="hidden text-base font-bold tracking-tight sm:inline">Point Of Sale</span>
    </a>
    <div class="flex items-center gap-0.5">
        <a href="{{ $langUrl }}" hreflang="{{ $locale === 'en' ? 'pt-BR' : 'en' }}" lang="{{ $locale === 'en' ? 'pt-BR' : 'en' }}" aria-label="{{ __('landing.common.lang_label') }}" class="inline-flex h-11 items-center gap-1 rounded-[8px] px-2 text-sm font-semibold text-muted-foreground hover:bg-muted">
            <x-icon name="globe" class="h-4 w-4" />{{ __('landing.common.lang_code') }}
        </a>
        <button type="button" onclick="window.posTheme.toggle()" aria-label="{{ __('landing.common.theme') }}" class="inline-flex h-11 w-11 items-center justify-center rounded-[8px] text-muted-foreground hover:bg-muted">
            <x-icon name="moon" class="h-5 w-5 icon-moon" /><x-icon name="sun" class="h-5 w-5 icon-sun" />
        </button>
        <a href="{{ route('login') }}" class="inline-flex h-11 items-center rounded-[8px] px-2.5 text-sm font-semibold hover:bg-muted">{{ __('landing.common.login') }}</a>
        <a href="{{ route('register') }}" class="inline-flex h-11 items-center rounded-[8px] bg-primary px-3.5 text-sm font-semibold text-primary-foreground hover:brightness-95">{{ __('landing.common.register_short') }}</a>
    </div>
</header>
