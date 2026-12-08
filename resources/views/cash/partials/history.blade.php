@php use App\Domain\Support\Money; @endphp

{{-- Histórico imutável de caixas fechados --}}
{{-- Histórico imutável de caixas fechados (corpo do acordeão "Histórico de turnos") --}}
<div class="px-[22px] pb-5 pt-3">
    <h3 class="sr-only">Histórico de caixas fechados</h3>
    @if($history->isEmpty())
        <p class="mt-2 text-sm text-muted-foreground">Nenhum caixa fechado ainda.</p>
    @else
        <div class="mt-4 overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-border text-muted-foreground">
                        <th class="py-2 pr-3 font-bold">Turno</th>
                        <th class="py-2 pr-3 font-bold">Fechamento</th>
                        <th class="py-2 pr-3 font-bold">Operador</th>
                        <th class="py-2 pr-3 text-right font-bold">Esperado (dinheiro)</th>
                        <th class="py-2 pr-3 text-right font-bold">Contado</th>
                        <th class="py-2 pr-3 text-right font-bold">Diferença</th>
                        <th class="py-2 font-bold">Justificativa</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @foreach($history as $h)
                        <tr>
                            <td class="py-3 pr-3 font-bold">#{{ $h->code }}</td>
                            <td class="py-3 pr-3">{{ $h->closed_at?->timezone(config('pos.timezone'))->format('d/m/Y H:i') }}</td>
                            <td class="py-3 pr-3">{{ $h->closedBy->name ?? '-' }}</td>
                            <td class="py-3 pr-3 text-right tabular-nums">{{ Money::format((int) $h->expected_cash_cents) }}</td>
                            <td class="py-3 pr-3 text-right tabular-nums">{{ Money::format((int) $h->counted_cash_cents) }}</td>
                            <td class="py-3 pr-3 text-right font-bold tabular-nums {{ (int) $h->difference_cents === 0 ? 'text-success' : 'text-destructive' }}">
                                {{ Money::format((int) $h->difference_cents) }}
                            </td>
                            <td class="py-3 text-muted-foreground">{{ $h->difference_reason ?: 'Batido' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4 no-print">{{ $history->links() }}</div>
        <p class="mt-3 text-[12.5px] text-muted-foreground">O fechamento é imutável: depois de fechar, o turno não reabre. Diferença pede motivo.</p>
    @endif
</div>
