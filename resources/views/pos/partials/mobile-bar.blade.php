{{-- Barra fixa mobile: o total nunca some da tela; o Cobrar vive aqui --}}
<div class="mobile-bar fixed inset-x-0 bottom-[var(--nav-h)] z-40 hidden items-center gap-3 border-t border-border bg-card px-4 py-2.5 shadow-[0_-10px_30px_-22px_rgb(28_25_23_/_0.35)] max-xl:flex" role="status">
    <div class="min-w-0">
        <div class="total-label text-[10px] max-[480px]:hidden">Total a pagar</div>
        <div class="total-wrap mt-0.5">
            <div class="value text-[29px] tracking-tight whitespace-nowrap max-[480px]:text-2xl" x-effect="window.setLiveTotal($el, totalCents)"><small>R$</small>0,00</div>
            <i class="fillet mt-0.5 !h-0.5" aria-hidden="true"></i>
        </div>
    </div>
    <button
        type="button"
        @click="openTender()"
        :disabled="cart.length === 0 || !registerOpen"
        data-testid="mobile-pay"
        class="ml-auto inline-flex h-[52px] shrink-0 items-center justify-center gap-2 rounded-[12px] bg-primary px-4 text-[15px] font-bold text-primary-foreground transition hover:bg-primary-hover active:translate-y-px disabled:cursor-not-allowed disabled:bg-muted disabled:text-muted-foreground max-[480px]:h-12 max-[480px]:px-3 max-[480px]:text-[13.5px]"
    >
        <span>Cobrar</span><span aria-hidden="true">·</span><span class="font-extrabold tabular-nums" x-text="window.formatBrl(totalCents)"></span>
    </button>
</div>
