@extends('layouts.app')

@section('title', 'Recibo '.$sale->formattedCode().' · Bipra')

@section('content')
<div
    x-data="{
        sales: @js($siblings),
        index: @js($initialIndex),
        get current() { return this.sales[this.index] ?? null; },
        fmt(c) { return window.formatBrl(c); },
        prev() { if (this.index > 0) this.index -= 1; },
        next() { if (this.index < this.sales.length - 1) this.index += 1; },
        go(i) { this.index = i; },
    }"
    class="mx-auto max-w-[720px]"
>
    <h1 class="sr-only">Recibo da venda</h1>
    <p class="no-print mb-3.5">
        <a href="{{ route('sales.index') }}" class="text-[13px] font-bold text-muted-foreground hover:text-foreground">← Voltar para as vendas</a>
    </p>

    {{-- Navegação entre vendas do turno: troca o cupom sem sair da tela --}}
    <div class="no-print mb-4 flex items-center justify-center gap-2.5" role="group" aria-label="Navegar entre vendas do turno">
        <button type="button" @click="prev()" :disabled="index === 0" data-testid="receipt-prev" aria-label="Venda anterior" class="h-12 w-12 shrink-0 rounded-full border border-border bg-card text-xl text-muted-foreground hover:border-accent-line hover:bg-accent hover:text-primary-text disabled:opacity-35 disabled:cursor-default">‹</button>
        <div class="flex min-w-0 gap-1.5 overflow-x-auto py-0.5">
            <template x-for="(s, i) in sales" :key="s.id">
                <button type="button" @click="go(i)" :aria-pressed="i === index ? 'true' : 'false'" :class="i === index ? 'bg-primary border-primary text-primary-foreground' : 'bg-card text-muted-foreground border-border hover:border-accent-line'" class="min-h-12 shrink-0 whitespace-nowrap rounded-[999px] border px-3.5 font-mono text-[13px] font-bold" x-text="s.code" :data-testid="'receipt-code-' + s.code"></button>
            </template>
        </div>
        <button type="button" @click="next()" :disabled="index === sales.length - 1" data-testid="receipt-next" aria-label="Venda seguinte" class="h-12 w-12 shrink-0 rounded-full border border-border bg-card text-xl text-muted-foreground hover:border-accent-line hover:bg-accent hover:text-primary-text disabled:opacity-35 disabled:cursor-default">›</button>
    </div>

    {{-- Cupom na primeira vista (imprime SÓ ele) --}}
    <div class="flex justify-center">
        <section class="receipt w-full max-w-[480px] rounded-[16px] border border-border bg-card px-5 pb-7 pt-7 font-mono shadow-soft sm:px-8 sm:pt-8" aria-label="Cupom da venda" data-testid="receipt">
            <template x-if="current">
                <div>
                    <h2 class="text-center font-sans text-[19px] font-extrabold tracking-tight">{{ $sale->store->name }}</h2>
                    <p class="mt-2 text-center text-xs leading-relaxed text-muted-foreground">
                        @if($sale->store->document) {{ $sale->store->document }}<br> @endif
                        {{ $sale->store->city }} · Recibo interno — não é documento fiscal
                    </p>
                    <template x-if="current.customer_name">
                        <p class="mt-2 text-center text-xs"><strong>Cliente:</strong> <span x-text="current.customer_name"></span></p>
                    </template>

                    <div class="my-4 border-t border-border"></div>

                    <table class="w-full border-collapse text-[13px]">
                        <thead>
                            <tr class="text-left">
                                <th class="pb-2 font-sans text-[11px] font-extrabold uppercase tracking-[0.08em] text-muted-foreground">Item</th>
                                <th class="pb-2 text-right font-sans text-[11px] font-extrabold uppercase tracking-[0.08em] text-muted-foreground">Qtd</th>
                                <th class="pb-2 text-right font-sans text-[11px] font-extrabold uppercase tracking-[0.08em] text-muted-foreground">Unitário</th>
                                <th class="pb-2 text-right font-sans text-[11px] font-extrabold uppercase tracking-[0.08em] text-muted-foreground">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="(item, i) in current.items" :key="current.id + '-' + i">
                                <tr>
                                    <td class="py-2 align-top">
                                        <span x-text="item.name"></span><template x-if="item.variant"><span class="text-muted-foreground" x-text="' (' + item.variant + ')'"></span></template>
                                    </td>
                                    <td class="py-2 text-right align-top tabular-nums" x-text="item.qty"></td>
                                    <td class="py-2 text-right align-top tabular-nums" x-text="fmt(item.unit_price_cents)"></td>
                                    <td class="py-2 text-right align-top tabular-nums" x-text="fmt(item.total_cents)"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>

                    <div class="my-4 border-t border-border"></div>

                    <table class="w-full border-collapse text-[13px]">
                        <tbody>
                            <tr><td>Subtotal</td><td class="text-right whitespace-nowrap tabular-nums" x-text="fmt(current.subtotal_cents)"></td></tr>
                            <tr><td>Desconto</td><td class="text-right whitespace-nowrap tabular-nums" x-text="fmt(current.discount_cents)"></td></tr>
                            <tr class="border-t border-foreground font-sans text-lg font-extrabold"><td class="pt-2.5">TOTAL</td><td class="pt-2.5 text-right whitespace-nowrap tabular-nums" x-text="fmt(current.total_cents)"></td></tr>
                            <template x-for="(p, i) in current.payments" :key="current.id + '-p' + i">
                                <tr><td x-text="p.label"></td><td class="text-right whitespace-nowrap tabular-nums" x-text="fmt(p.amount_cents)"></td></tr>
                            </template>
                            <template x-if="current.payments.length === 0 && current.receivables.length > 0">
                                <tr><td class="text-muted-foreground">Entrada</td><td class="text-right whitespace-nowrap tabular-nums">R$ 0,00</td></tr>
                            </template>
                            <template x-if="current.receivables.length > 0">
                                <tr><td class="font-bold">Total pago</td><td class="text-right whitespace-nowrap font-bold tabular-nums" x-text="fmt(current.paid_cents)"></td></tr>
                            </template>
                            <template x-if="current.receivables.length > 0">
                                <tr class="font-bold"><td :class="current.balance_cents > 0 ? 'text-warning-text' : 'text-success-text'">Resto a pagar</td><td class="text-right whitespace-nowrap tabular-nums" :class="current.balance_cents > 0 ? 'text-warning-text' : 'text-success-text'" x-text="fmt(current.balance_cents)"></td></tr>
                                <template x-if="current.is_written_off">
                                    <tr class="font-bold text-destructive"><td>Baixado como perda</td><td class="text-right whitespace-nowrap tabular-nums" x-text="fmt(current.written_off_cents)"></td></tr>
                                </template>
                            </template>
                            <template x-if="current.change_cents > 0 || current.receivables.length === 0">
                                <tr><td>Troco</td><td class="text-right whitespace-nowrap tabular-nums" x-text="fmt(current.change_cents)"></td></tr>
                            </template>
                        </tbody>
                    </table>

                    <template x-if="current.receivables.length > 0">
                        <div class="mt-4 border-t border-border pt-3.5" data-testid="receipt-installments">
                            <div class="font-sans text-[11px] font-extrabold uppercase tracking-[0.08em] text-muted-foreground">Parcelas a receber</div>
                            <table class="mt-2 w-full border-collapse text-[12px]">
                                <tbody>
                                    <template x-for="inst in current.receivables" :key="current.id + '-r' + inst.id">
                                        <tr class="border-b border-border/60 last:border-b-0">
                                            <td class="py-1.5 font-bold" x-text="inst.label"></td>
                                            <td class="py-1.5 tabular-nums text-muted-foreground" x-text="inst.due_date"></td>
                                            <td class="py-1.5 text-right font-bold tabular-nums" x-text="fmt(inst.amount_cents)"></td>
                                            <td class="py-1.5 pl-2 text-right font-sans text-[11px] font-bold">
                                                <template x-if="inst.is_paid && inst.receipt_url">
                                                    <span class="key-badge key-paid"><svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg><span x-text="'Paga · ' + (inst.paid_method_label || '')"></span></span>
                                                </template>
                                                <template x-if="!inst.is_paid">
                                                    <span class="key-badge" :class="inst.is_overdue ? 'key-error' : 'key-pending'">
                                                        <svg x-show="inst.is_overdue" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                                                        <svg x-show="!inst.is_overdue" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
                                                        <span x-text="inst.status_label"></span>
                                                    </span>
                                                </template>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                            <template x-if="current.balance_cents > 0">
                                <p class="no-print mt-2 text-right font-sans text-xs">
                                    <a href="{{ route('receivables.index') }}" class="font-bold text-primary-text hover:underline">Dar baixa em A receber →</a>
                                </p>
                            </template>
                        </div>
                    </template>

                    <p class="mt-4 text-center">
                        <template x-if="current.is_cancelled || current.is_written_off">
                            <span class="key-badge key-error"><svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg><span x-text="current.is_cancelled ? 'CANCELADA' : 'ENCERRADA POR PERDA'"></span></span>
                        </template>
                        <template x-if="current.is_partial && !current.is_cancelled && !current.is_written_off">
                            <span class="key-badge key-pending"><svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg><span x-text="'PARCIAL'"></span></span>
                        </template>
                        <template x-if="!current.is_partial && !current.is_cancelled && !current.is_written_off">
                            <span class="key-badge key-paid"><svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg><span x-text="current.receivables.length > 0 ? 'QUITADA' : 'PAGO'"></span></span>
                        </template>
                    </p>

                    <div class="mx-auto mt-4 w-[118px]" x-html="window.qrSvg(current.code)"></div>
                    <p class="mt-3 text-center text-[11px] leading-relaxed text-muted-foreground">QR ilustrativo — não é um BR Code real. O link público desta venda fica na linha de ações abaixo.</p>
                    <p class="mt-3.5 text-center text-xs text-muted-foreground">{{ $sale->store->receipt_footer ?? '' }}<br><span x-text="current.code"></span> · <span x-text="current.sold_at"></span></p>

                    <template x-if="current.is_written_off">
                        <div class="no-print mt-4 rounded-[10px] border border-destructive/30 bg-destructive/10 p-3 text-xs text-destructive" data-testid="write-off-note">
                            <strong>Encerrada por perda</strong> por <span x-text="current.written_off_by || '-'"></span>: <span x-text="current.write_off_reason"></span>
                        </div>
                    </template>

                    <template x-if="current.is_cancelled">
                        <div class="mt-4 rounded-[10px] border border-destructive/30 bg-destructive/10 p-3 text-xs text-destructive">
                            <strong>Cancelada</strong> por <span x-text="current.cancelled_by || '-'"></span>: <span x-text="current.cancel_reason"></span>
                        </div>
                    </template>
                </div>
            </template>
        </section>
    </div>

    {{-- Uma única linha discreta de ações abaixo do cupom --}}
    <div class="no-print mx-auto mt-6 flex max-w-[560px] flex-wrap items-center justify-center gap-2">
        <template x-if="current">
            <div class="contents">
                <a :href="current.thermal_80_url" target="_blank" class="inline-flex min-h-12 items-center rounded-[12px] border border-input bg-card px-3.5 text-[13.5px] font-bold hover:bg-muted">Térmico 80 mm</a>
                <a :href="current.thermal_58_url" target="_blank" class="inline-flex min-h-12 items-center rounded-[12px] border border-input bg-card px-3.5 text-[13.5px] font-bold hover:bg-muted">58 mm</a>
                <a :href="current.pdf_url" target="_blank" class="inline-flex min-h-12 items-center rounded-[12px] border border-input bg-card px-3.5 text-[13.5px] font-bold hover:bg-muted">PDF A4</a>
                <a href="{{ $whatsAppUrl }}" target="_blank" rel="noopener" class="inline-flex min-h-12 items-center rounded-[12px] border border-input bg-card px-3.5 text-[13.5px] font-bold text-success hover:bg-muted">WhatsApp</a>
                <button type="button" onclick="window.print()" class="inline-flex min-h-12 items-center rounded-[12px] border border-input bg-card px-3.5 text-[13.5px] font-bold hover:bg-muted" data-testid="reprint-note-btn">Imprimir cupom</button>
            </div>
        </template>

        {{-- Reimprimir diz "2ª via" e conta por venda (registro na auditoria) --}}
        <form method="POST" :action="current?.reprint_url" class="contents">
            @csrf
            <button type="submit" class="inline-flex min-h-12 items-center rounded-[12px] border border-input bg-background px-3.5 text-[13.5px] font-bold hover:bg-muted" data-testid="reprint-btn">Reimprimir · 2ª via</button>
        </form>

        <p class="w-full text-center text-[12.5px] text-muted-foreground" data-testid="reprint-note" x-text="current ? (current.reprint_count === 0 ? 'Ainda não reimpresso.' : 'Reimpresso ' + current.reprint_count + '× nesta venda. Cada reimpressão fica registrada na auditoria.') : ''"></p>

        <div class="w-full">
            <label for="public_link" class="sr-only">Link público do cliente (sem login)</label>
            <input id="public_link" readonly value="{{ $publicUrl }}" class="h-11 w-full rounded-[10px] border border-input bg-background px-2.5 text-center text-sm">
        </div>
    </div>

    @if($canCancel)
    <section class="no-print mx-auto mt-6 max-w-[560px] rounded-[16px] border border-destructive/30 bg-card p-5 shadow-soft">
        <h2 class="text-sm font-extrabold text-destructive-text">Cancelar venda</h2>
        <p class="mt-1 text-xs text-muted-foreground">Os itens voltam automaticamente para o estoque e o caixa é atualizado. O cancelamento fica registrado na auditoria e não pode ser desfeito.</p>
        <form method="POST" :action="current?.cancel_url" class="mt-3 space-y-3" data-confirm="Cancelar esta venda?" data-confirm-text="O estoque volta e o valor sai do caixa. O cancelamento fica registrado na auditoria e não pode ser desfeito." data-confirm-label="Cancelar venda" data-confirm-tone="danger">
            @csrf
            <div>
                <label for="cancel_reason" class="block text-sm font-bold">Motivo obrigatório</label>
                <input id="cancel_reason" name="cancel_reason" required placeholder="Ex.: Cliente desistiu / item duplicado" class="mt-1 h-11 w-full rounded-[10px] border border-input bg-background px-3 text-sm">
            </div>
            <button type="submit" class="h-11 w-full rounded-[12px] bg-destructive text-sm font-extrabold text-white hover:brightness-95">
                Cancelar venda e estornar estoque
            </button>
        </form>
    </section>
    @elseif($hasPaidInstallment && ! $sale->isCancelled())
    <section class="no-print mx-auto mt-6 max-w-[560px] rounded-[16px] border border-border bg-card p-4 text-xs text-muted-foreground shadow-soft">
        <strong class="text-foreground">Cancelamento bloqueado:</strong> esta venda já possui parcela baixada. Para devolução ao cliente sem corromper o caixa, registre uma sangria no turno atual com justificativa e ajuste a entrada no estoque. Saldo que não será recebido pode ser baixado como perda em A receber.
    </section>
    @endif
</div>
@endsection
