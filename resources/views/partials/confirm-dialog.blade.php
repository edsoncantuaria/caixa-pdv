{{-- Confirmação do sistema: único ponto de confirmação do produto (nunca confirm() nativo).
     Uso em formulário: data-confirm="Título" data-confirm-text="..." data-confirm-label="Apagar" data-confirm-tone="danger".
     Uso em JS: await window.posConfirm({ title, text, confirmLabel, tone }). --}}
<div
    x-data="{
        open: false, title: '', text: '', confirmLabel: 'Confirmar', cancelLabel: 'Cancelar', tone: 'primary', resolver: null,
        show(d) {
            this.title = d.title || 'Confirmar ação';
            this.text = d.text || '';
            this.confirmLabel = d.confirmLabel || 'Confirmar';
            this.cancelLabel = d.cancelLabel || 'Cancelar';
            this.tone = d.tone || 'primary';
            this.resolver = d.resolve;
            this.open = true;
            this.$nextTick(() => this.$refs.cancel.focus());
        },
        answer(v) { this.open = false; if (this.resolver) { this.resolver(v); this.resolver = null; } },
    }"
    @pos-confirm.window="show($event.detail)"
    @keydown.escape.window="open && answer(false)"
    x-show="open"
    x-transition.opacity
    style="display:none"
    class="fixed inset-0 z-[60] flex items-end justify-center bg-foreground/50 p-4 sm:items-center"
    @click.self="answer(false)"
>
    <div role="alertdialog" aria-modal="true" aria-labelledby="confirm-title" aria-describedby="confirm-text" class="w-full max-w-md rounded-[16px] border border-border bg-card p-6 shadow-float">
        <h2 id="confirm-title" class="text-lg font-bold tracking-tight" x-text="title"></h2>
        <p id="confirm-text" class="mt-2 text-sm leading-relaxed text-muted-foreground" x-show="text" x-text="text"></p>
        <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <button type="button" x-ref="cancel" @click="answer(false)" class="h-11 rounded-[8px] border border-input px-5 text-sm font-semibold hover:bg-muted" x-text="cancelLabel"></button>
            <button type="button" @click="answer(true)" :class="tone === 'danger' ? 'bg-destructive text-white' : 'bg-primary text-primary-foreground'" class="h-11 rounded-[8px] px-5 text-sm font-semibold transition-[filter] hover:brightness-95" x-text="confirmLabel"></button>
        </div>
    </div>
</div>
