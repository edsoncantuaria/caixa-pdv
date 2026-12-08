{{-- Baixa como perda: vale para todo o saldo pendente da venda --}}
@error('write_off')
    <p role="alert" class="rounded-[12px] bg-destructive/10 px-4 py-3 text-sm font-semibold text-destructive">{{ $message }}</p>
@enderror
@error('write_off_reason')
    <p role="alert" class="rounded-[12px] bg-destructive/10 px-4 py-3 text-sm font-semibold text-destructive">{{ $message }}</p>
@enderror
<div
    x-show="lossItem !== null"
    x-transition
    style="display:none"
    class="fixed inset-0 z-50 flex items-end justify-center bg-foreground/40 p-4 pb-24 sm:items-center sm:pb-4"
    @click.self="lossItem = null"
    @keydown.escape.window="lossItem = null"
>
    <section role="dialog" aria-modal="true" aria-labelledby="write-off-title" data-testid="write-off-dialog" class="w-full max-w-md rounded-[16px] border border-border bg-card p-6 shadow-float">
        <div class="flex items-center justify-between gap-2">
            <h2 id="write-off-title" class="text-lg font-extrabold tracking-tight">Baixar como perda</h2>
            <button type="button" @click="lossItem = null" class="rounded-[10px] px-2.5 py-1 text-sm font-bold text-muted-foreground hover:bg-muted">Fechar</button>
        </div>

        <template x-if="lossItem">
            <form method="POST" :action="lossItem.action" class="mt-4 space-y-4">
                @csrf
                <div class="rounded-[12px] bg-background p-3.5 text-sm">
                    <div class="font-bold" x-text="lossItem.customer + ' · ' + lossItem.code"></div>
                    <div class="mt-1 flex items-baseline justify-between">
                        <span class="text-xs text-muted-foreground">Todo o saldo pendente</span>
                        <strong class="font-mono text-xl font-extrabold tabular-nums" x-text="lossItem.amount"></strong>
                    </div>
                </div>
                <div>
                    <label for="write_off_reason" class="block text-sm font-bold">Motivo obrigatório</label>
                    <input id="write_off_reason" name="write_off_reason" required maxlength="240" class="mt-1 h-11 w-full rounded-[10px] border border-input bg-background px-3 text-sm">
                </div>
                <p class="text-xs text-muted-foreground">Não movimenta o caixa e não pode ser desfeito.</p>
                <button type="submit" data-testid="confirm-write-off" class="h-12 w-full rounded-[12px] bg-destructive text-sm font-extrabold text-white hover:brightness-95">Encerrar por perda</button>
            </form>
        </template>
    </section>
</div>
