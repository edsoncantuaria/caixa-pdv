{{-- QR Code Pix estático (BR Code real, gerado pelo servidor) --}}
<div x-show="pixModal" x-transition class="fixed inset-0 z-[70] flex items-center justify-center bg-foreground/50 p-4" style="display:none" @click.self="pixModal = null" @keydown.escape.window="pixModal = null">
    <div class="w-full max-w-sm rounded-[16px] border border-border bg-card p-6 text-center shadow-float" role="dialog" aria-modal="true" aria-label="Cobrança Pix">
        <h2 class="text-lg font-extrabold">Cobrança Pix (BR Code estático)</h2>
        <p class="mt-1 text-xs text-muted-foreground">O cliente lê o QR abaixo e você confirma o recebimento no app do seu banco.</p>
        <div class="my-4 text-2xl font-extrabold tabular-nums text-primary-text" x-text="window.formatBrl(pixModal?.amount_cents)"></div>
        <div class="mx-auto flex w-56 items-center justify-center rounded-[16px] border border-border bg-white p-3" x-html="pixModal?.qr_svg"></div>
        <textarea readonly class="mt-3 h-16 w-full rounded-[10px] border border-input bg-background p-2 font-mono text-[11px]" x-text="pixModal?.payload" aria-label="Código Pix copia e cola"></textarea>
        <div class="mt-4 flex gap-2">
            <button type="button" @click="navigator.clipboard?.writeText(pixModal.payload); window.dispatchEvent(new CustomEvent('pos-toast', { detail: 'Pix Copia e Cola copiado!' }))" class="h-11 flex-1 rounded-[10px] border border-input bg-background text-sm font-bold hover:bg-muted">Copiar código</button>
            <button type="button" @click="pixModal = null" class="h-11 flex-1 rounded-[10px] bg-primary text-sm font-extrabold text-primary-foreground hover:bg-primary-hover">Fechar</button>
        </div>
    </div>
</div>
