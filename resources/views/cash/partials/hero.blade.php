{{-- Primeira vista: UM número (a diferença, ao vivo) e UM botão mel. --}}
<section class="pt-6 pb-5 text-center" aria-label="Diferença da contagem" aria-live="polite">
    <span class="total-label block" x-text="hide ? 'Fechamento cego' : 'Diferença da contagem'"></span>
    <p class="mt-2.5 text-[clamp(56px,7vw,96px)] font-extrabold leading-[1.05] tracking-tight tabular-nums transition-colors" data-testid="close-diff" :class="hide ? '' : (totalDiff === 0 ? 'text-foreground' : 'text-destructive')" x-text="hide ? '—' : ((totalDiff === 0 ? '' : (totalDiff > 0 ? '+' : '−')) + 'R$ ' + (Math.abs(totalDiff) / 100).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }))"><small>R$</small>0,00</p>

    <p class="mt-3.5 inline-block rounded-[12px] px-4 py-3 text-[15px] font-bold" :class="hide ? 'bg-muted text-muted-foreground' : (totalDiff === 0 ? 'bg-success/10 text-success-text' : 'bg-destructive/10 text-destructive')" x-text="hide ? 'Fechamento cego: a diferença é calculada ao fechar.' : (totalDiff === 0 ? 'Sem diferença — caixa confere. Pode fechar o turno.' : (totalDiff > 0 ? 'Sobra de ' + fmt(totalDiff) + ' — confira a contagem antes de fechar.' : 'Falta de ' + fmt(-totalDiff) + ' — confira a contagem antes de fechar.'))"></p>

    <p class="mt-2.5 text-sm font-semibold text-muted-foreground" x-show="!hide" style="display:none">
        Contado <strong class="tabular-nums text-foreground" x-text="fmt(countedCashCents)"></strong> · esperado <span class="tabular-nums" x-text="fmt(expectedCashCents)"></span> (dinheiro)
    </p>

    {{-- Barra fina: contado vs esperado; fica verde quando confere --}}
    <div class="mx-auto mt-4 w-full min-w-0 max-w-[420px]" x-show="!hide" style="display:none">
        <div class="progress-track"><i :class="countedCashCents === expectedCashCents ? 'full' : ''" :style="'width:' + (expectedCashCents > 0 ? Math.min(100, (countedCashCents / expectedCashCents) * 100) : 0) + '%'"></i></div>
        <p class="mt-2 text-[13px] font-semibold text-muted-foreground" x-text="countedCashCents === expectedCashCents ? 'Contado ' + fmt(countedCashCents) + ' de ' + fmt(expectedCashCents) + ' esperado — bateu.' : 'Contado ' + fmt(countedCashCents) + ' de ' + fmt(expectedCashCents) + ' esperado'"></p>
    </div>

    <button type="button" @click="askClose()" data-testid="close-register" class="mt-5 inline-flex min-h-[56px] min-w-[300px] items-center justify-center rounded-[12px] bg-primary px-[26px] text-[17px] font-extrabold text-primary-foreground transition hover:bg-primary-hover active:translate-y-px max-sm:w-full max-sm:min-w-0">
        Fechar caixa
    </button>
</section>
