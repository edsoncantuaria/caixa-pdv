{{-- Barra móvel da sacola e bottom sheet --}}
<div class="fixed right-4 bottom-24 left-4 z-30 xl:hidden" x-show="itemCount > 0" style="display:none">
    <button type="button" @click="mobileCartOpen = true" class="flex h-14 w-full items-center justify-between rounded-[999px] bg-primary px-5 text-sm font-bold text-primary-foreground shadow-float">
        <span><span x-text="itemCount"></span> <span x-text="itemCount === 1 ? 'item' : 'itens'"></span></span>
        <span>Cobrar · <span x-text="window.formatBrl(totalCents)"></span> →</span>
    </button>
</div>

<div x-show="mobileCartOpen" x-transition class="fixed inset-0 z-50 flex items-end bg-foreground/40 xl:hidden" style="display:none" @click.self="mobileCartOpen = false">
    <div class="flex max-h-[85vh] w-full flex-col overflow-hidden rounded-t-[20px] border-t border-border bg-card shadow-float">
        <div class="flex justify-end px-5 pt-4">
            <button type="button" @click="mobileCartOpen = false" class="rounded-[12px] bg-muted px-3 py-1.5 text-sm font-semibold">Fechar</button>
        </div>
        @include('pos.partials.cart-panel')
    </div>
</div>
