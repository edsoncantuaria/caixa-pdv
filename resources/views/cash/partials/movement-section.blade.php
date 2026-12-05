@php
    use App\Domain\Support\Money;
    $tz = config('pos.timezone');
@endphp

{{-- Sangria e suprimento do turno --}}
<section class="rounded-[12px] border border-border bg-card p-5 shadow-soft">
    <h2 class="text-base font-bold">Sangria e suprimento</h2>
    <p class="mt-0.5 text-xs text-muted-foreground">Toda entrada ou retirada de dinheiro da gaveta entra no esperado, com motivo.</p>
    <div class="mt-4 grid gap-3 sm:grid-cols-2">
        <div>
            <label for="mov_type" class="block text-xs font-semibold">Tipo</label>
            <select id="mov_type" form="movement-form" name="type" class="mt-1 h-11 w-full rounded-[8px] border border-input bg-background px-3 text-sm font-semibold">
                <option value="withdrawal">Sangria (retirar)</option>
                <option value="supply">Suprimento (colocar troco)</option>
            </select>
        </div>
        <div>
            <label for="mov_amount" class="block text-xs font-semibold">Valor (R$)</label>
            <input id="mov_amount" form="movement-form" name="amount" required inputmode="decimal" placeholder="50,00" class="mt-1 h-11 w-full rounded-[8px] border border-input bg-background px-3 text-sm font-semibold tabular-nums">
        </div>
        <div>
            <label for="mov_reason" class="block text-xs font-semibold">Motivo</label>
            <input id="mov_reason" form="movement-form" name="reason" required placeholder="Ex.: depósito no cofre" class="mt-1 h-11 w-full rounded-[8px] border border-input bg-background px-3 text-sm">
        </div>
        <div>
            <label for="mov_dest" class="block text-xs font-semibold">Destino ou origem (opcional)</label>
            <input id="mov_dest" form="movement-form" name="destination_or_origin" placeholder="Ex.: cofre, banco" class="mt-1 h-11 w-full rounded-[8px] border border-input bg-background px-3 text-sm">
        </div>
    </div>
    <button type="submit" form="movement-form" class="mt-4 h-11 rounded-[8px] border border-input bg-background px-4 text-sm font-semibold hover:bg-muted">Registrar movimentação</button>

    <div class="mt-5 border-t border-border pt-4">
        <h3 class="text-xs font-semibold text-muted-foreground">Movimentações deste turno</h3>
        @if($movements->isEmpty())
            <p class="mt-2 text-sm text-muted-foreground">Nenhuma sangria ou suprimento registrado ainda.</p>
        @else
            <ul class="mt-2 divide-y divide-border">
                @foreach($movements as $m)
                    <li class="flex items-center justify-between py-2.5 text-sm">
                        <div>
                            <span class="font-semibold {{ $m->type === 'withdrawal' ? 'text-destructive' : 'text-success' }}">{{ $m->type === 'withdrawal' ? 'Sangria' : 'Suprimento' }}</span>
                            <span>· {{ $m->reason }}</span>
                            <div class="text-xs text-muted-foreground">{{ $m->user->name ?? '-' }} · {{ \Illuminate\Support\Carbon::parse($m->created_at)->timezone($tz)->format('H:i') }}</div>
                        </div>
                        <span class="font-semibold tabular-nums">{{ Money::format($m->amount_cents) }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</section>
