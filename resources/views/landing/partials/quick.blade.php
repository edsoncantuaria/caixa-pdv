{{-- Faixa única: cada destino é uma tela real do sistema --}}
<nav class="mt-6 grid grid-cols-2 gap-3 px-5 lg:grid-cols-4 lg:px-10" aria-label="Conheça o sistema">
    <a href="#como" class="flex flex-col gap-0.5 rounded-[12px] border border-border bg-card p-4 transition hover:border-accent-line hover:bg-accent">
        <strong class="text-[15px] font-extrabold">{{ __('landing.quick.como') }}</strong>
        <span class="text-[13px] leading-snug text-muted-foreground">{{ __('landing.quick.como_sub') }}</span>
    </a>
    <a href="{{ route('cash.index') }}" class="flex flex-col gap-0.5 rounded-[12px] border border-border bg-card p-4 transition hover:border-accent-line hover:bg-accent">
        <strong class="text-[15px] font-extrabold">{{ __('landing.quick.fechar') }}</strong>
        <span class="text-[13px] leading-snug text-muted-foreground">{{ __('landing.quick.fechar_sub') }}</span>
    </a>
    <a href="{{ route('products.index') }}" class="flex flex-col gap-0.5 rounded-[12px] border border-border bg-card p-4 transition hover:border-accent-line hover:bg-accent">
        <strong class="text-[15px] font-extrabold">{{ __('landing.quick.estoque') }}</strong>
        <span class="text-[13px] leading-snug text-muted-foreground">{{ __('landing.quick.estoque_sub') }}</span>
    </a>
    <a href="#planos" class="flex flex-col gap-0.5 rounded-[12px] border border-border bg-card p-4 transition hover:border-accent-line hover:bg-accent">
        <strong class="text-[15px] font-extrabold">{{ __('landing.quick.planos') }}</strong>
        <span class="text-[13px] leading-snug text-muted-foreground">{{ __('landing.quick.planos_sub') }}</span>
    </a>
</nav>
