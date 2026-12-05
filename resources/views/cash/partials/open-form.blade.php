<section class="max-w-xl rounded-[12px] border border-border bg-card p-6 shadow-soft">
    <span class="rounded-[8px] bg-warning/15 px-2.5 py-1 text-xs font-semibold text-warning">Caixa fechado</span>
    <h2 class="mt-3 text-xl font-bold tracking-tight">Abrir novo turno</h2>
    <p class="mt-1 text-sm text-muted-foreground">Conte o dinheiro de troco que está na gaveta e registre a abertura. É a base da conferência no fechamento.</p>

    <form method="POST" action="{{ route('cash.open') }}" class="mt-5 space-y-4">
        @csrf
        <div>
            <label for="opening_float" class="block text-xs font-semibold">Fundo de troco inicial (R$)</label>
            <input id="opening_float" name="opening_float" value="{{ old('opening_float', '150,00') }}" required inputmode="decimal" class="mt-1 h-12 w-full rounded-[8px] border border-input bg-background px-3 text-xl font-bold tabular-nums">
        </div>
        <div>
            <label for="open_notes" class="block text-xs font-semibold">Observação (opcional)</label>
            <input id="open_notes" name="notes" value="{{ old('notes') }}" placeholder="Ex.: turno da manhã" class="mt-1 h-11 w-full rounded-[8px] border border-input bg-background px-3 text-sm">
        </div>
        <button type="submit" class="h-12 w-full rounded-[8px] bg-primary text-sm font-semibold text-primary-foreground hover:brightness-95">Abrir caixa</button>
    </form>
</section>
