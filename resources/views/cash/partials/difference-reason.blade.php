{{-- Justificativa obrigatória quando o total não bate --}}
<section class="rounded-[12px] border border-border bg-card p-5 shadow-soft">
    <label for="difference_reason" class="block text-base font-bold">Justificativa da diferença</label>
    <p class="mt-0.5 text-xs text-muted-foreground">Obrigatória quando o total não bate em R$ 0,00. Fica registrada para auditoria.</p>
    <textarea id="difference_reason" name="difference_reason" rows="3" x-model="reason" placeholder="Ex.: faltaram R$ 4,00 em moedas no troco da manhã" class="mt-3 w-full rounded-[8px] border border-input bg-background p-3 text-sm"></textarea>
</section>
