<div class="max-w-xl rounded-[16px] border border-border bg-card p-6 shadow-soft">
    <span class="rounded-[999px] bg-warning/15 px-2.5 py-1 text-xs font-bold text-warning-text">Caixa fechado</span>
    <h2 class="mt-3 text-xl font-extrabold tracking-tight">Abrir novo turno</h2>
    <p class="mt-1 text-sm text-muted-foreground">Conte o dinheiro de troco que está na gaveta e registre a abertura. É a base da conferência no fechamento.</p>

    <form method="POST" action="{{ route('cash.open') }}" class="mt-5 space-y-4">
        @csrf
        <div>
            <label for="opening_float" class="block text-xs font-bold">Fundo de troco inicial (R$)</label>
            <input id="opening_float" name="opening_float" value="{{ old('opening_float', '150,00') }}" required inputmode="decimal" class="mt-1 h-12 w-full rounded-[10px] border border-input bg-background px-3 font-mono text-xl font-bold tabular-nums">
        </div>
        <div>
            <label for="open_notes" class="block text-xs font-bold">Observação (opcional)</label>
            <input id="open_notes" name="notes" value="{{ old('notes') }}" placeholder="Ex.: turno da manhã" class="mt-1 h-11 w-full rounded-[10px] border border-input bg-background px-3 text-sm">
        </div>
        <button type="submit" class="h-12 w-full rounded-[12px] bg-primary text-sm font-extrabold text-primary-foreground hover:bg-primary-hover">Abrir caixa</button>
    </form>
</div>
