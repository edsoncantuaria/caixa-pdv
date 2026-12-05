{{-- Status do balcão, conexão, fila offline e atalho da gaveta --}}
<div class="flex items-center justify-between gap-3">
    <div class="flex min-w-0 items-center gap-x-4 gap-y-1">
        <h1 class="hidden truncate text-base font-bold text-primary-text sm:block">{{ $store->name }}</h1>
        @if($activeRegister)
            <span class="inline-flex shrink-0 items-center gap-2 text-sm font-medium text-foreground">
                <span class="h-2 w-2 rounded-full bg-success"></span>
                Caixa #{{ $activeRegister->code }} aberto
            </span>
            <span class="hidden truncate text-sm text-muted-foreground sm:inline">{{ auth()->user()->name }}</span>
        @else
            <a href="{{ route('cash.index') }}" class="rounded-[8px] bg-warning/15 px-3 py-1 text-xs font-semibold text-warning hover:underline">Caixa fechado · Abrir agora</a>
        @endif
    </div>
    <div class="flex shrink-0 items-center gap-2">
        <span x-show="online" class="inline-flex items-center gap-1.5 rounded-[8px] bg-success/12 px-2.5 py-1 text-xs font-semibold text-success"><span class="h-1.5 w-1.5 rounded-full bg-success"></span>Online</span>
        <span x-show="!online" class="rounded-[8px] bg-warning/15 px-2.5 py-1 text-xs font-semibold text-warning" style="display:none">Offline, vendas ficam na fila local</span>
        <button type="button" x-show="offlineQueue.length > 0" @click="syncOfflineQueue()" class="rounded-[8px] bg-info/15 px-2.5 py-1 text-xs font-semibold text-info" style="display:none">
            Sincronizar (<span x-text="offlineQueue.length"></span>)
        </button>
        <button type="button" @click="kickDrawer()" aria-label="Abrir gaveta" class="inline-flex h-10 items-center gap-2 rounded-[8px] border border-input bg-card px-2.5 text-xs font-semibold hover:bg-muted sm:px-3">
            <svg class="h-4 w-4 text-primary-text" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="12" x="2" y="6" rx="2"/><path d="M9 12h6"/></svg>
            <span class="hidden sm:inline">Abrir gaveta</span>
        </button>
    </div>
</div>

@if(! $activeRegister)
    <div class="rounded-[12px] border border-warning/30 bg-card p-5 shadow-soft">
        <h2 class="text-base font-bold">O caixa está fechado</h2>
        <p class="mt-1 text-sm text-muted-foreground">Informe o fundo de troco que está na gaveta para liberar vendas e recibos.</p>
        <form method="POST" action="{{ route('cash.open') }}" class="mt-3 flex flex-wrap items-end gap-3">
            @csrf
            <div>
                <label for="quick_open_float" class="block text-xs font-semibold">Fundo de troco (R$)</label>
                <input id="quick_open_float" name="opening_float" value="100,00" required class="mt-1 h-11 w-40 rounded-[8px] border border-input bg-background px-3 text-sm font-bold tabular-nums">
            </div>
            <button type="submit" class="h-11 rounded-[8px] bg-primary px-5 text-sm font-semibold text-primary-foreground hover:brightness-95">Abrir caixa agora</button>
        </form>
    </div>
@endif
