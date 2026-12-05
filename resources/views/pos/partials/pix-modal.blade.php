{{-- QR Code Pix estático (BR Code) --}}
<div x-show="pixModal" x-transition class="fixed inset-0 z-50 flex items-center justify-center bg-foreground/50 p-4" style="display:none" @click.self="pixModal = null">
    <div class="w-full max-w-sm rounded-[16px] border border-border bg-card p-6 text-center shadow-float">
        <h2 class="text-lg font-bold">Cobrança Pix (BR Code estático)</h2>
        <p class="mt-1 text-xs text-muted-foreground">O cliente lê o QR abaixo e você confirma o recebimento no app do seu banco.</p>
        <div class="my-4 text-2xl font-bold text-primary-text tabular-nums" x-text="window.formatBrl(pixModal?.amount_cents)"></div>
        <div class="mx-auto flex w-56 items-center justify-center rounded-[16px] border border-border bg-white p-3" x-html="pixModal?.qr_svg"></div>
        <textarea readonly class="mt-3 h-16 w-full rounded-[6px] border border-input bg-background p-2 text-[11px]" x-text="pixModal?.payload"></textarea>
        <div class="mt-4 flex gap-2">
            <button type="button" @click="navigator.clipboard?.writeText(pixModal.payload); window.dispatchEvent(new CustomEvent('pos-toast', { detail: 'Pix Copia e Cola copiado!' }))" class="h-10 flex-1 rounded-[8px] border border-input bg-background text-sm font-semibold">Copiar código</button>
            <button type="button" @click="activeMethod = 'pix'; addPayment(pixModal.amount_cents); pixModal = null" class="h-10 flex-1 rounded-[8px] bg-primary text-sm font-semibold text-primary-foreground">Confirmar recebido</button>
        </div>
    </div>
</div>
