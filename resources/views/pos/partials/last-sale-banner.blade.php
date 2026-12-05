{{-- Banner da última venda concluída --}}
<div x-show="lastSale" x-transition class="rounded-[12px] border border-success/30 bg-card p-4 shadow-soft" style="display:none">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <div class="text-xs font-semibold text-success">Venda concluída</div>
            <div class="text-base font-bold">
                Recibo <span x-text="lastSale?.code"></span> · <span class="tabular-nums" x-text="window.formatBrl(lastSale?.total_cents)"></span>
                <template x-if="lastSale && lastSale.change_cents > 0">
                    <span class="ml-2 text-primary-text">Troco <span class="tabular-nums" x-text="window.formatBrl(lastSale.change_cents)"></span></span>
                </template>
            </div>
        </div>
        <div class="flex flex-wrap gap-2">
            <a :href="lastSale?.receipt_url" class="rounded-[8px] border border-input bg-background px-3 py-2 text-xs font-semibold hover:bg-muted">Ver recibo</a>
            <a :href="lastSale?.thermal_url" target="_blank" class="rounded-[8px] bg-primary px-3 py-2 text-xs font-semibold text-primary-foreground">Imprimir 80 mm</a>
            <a :href="lastSale?.pdf_url" target="_blank" class="rounded-[8px] border border-input bg-background px-3 py-2 text-xs font-semibold hover:bg-muted">PDF</a>
        </div>
    </div>
</div>
