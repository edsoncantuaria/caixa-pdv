{{-- Conferência esperado x contado por forma de pagamento --}}
<section class="overflow-hidden rounded-[12px] border border-border bg-card shadow-soft">
    <div class="flex items-center justify-between border-b border-border px-5 py-4">
        <div>
            <h2 class="text-base font-bold">Conferência por forma de pagamento</h2>
            <p class="text-xs text-muted-foreground">Digite o valor contado. A diferença aparece na hora. Depois de fechar, o turno fica travado no histórico.</p>
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="bg-background text-left text-xs text-muted-foreground">
                    <th class="px-5 py-2.5 font-medium">Forma</th>
                    <th class="px-3 py-2.5 text-right font-medium">Esperado</th>
                    <th class="px-3 py-2.5 text-right font-medium">Contado</th>
                    <th class="px-5 py-2.5 text-right font-medium">Diferença</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border">
                @foreach($paymentMethods as $key => $label)
                    <tr>
                        <td class="px-5 py-3 font-semibold">{{ $label }}</td>
                        <td class="px-3 py-3 text-right tabular-nums text-muted-foreground">
                            @if($hideExpected) — @else <span x-text="fmt(exp['{{ $key }}'])"></span> @endif
                        </td>
                        <td class="px-3 py-3 text-right">
                            <input
                                name="counted[{{ $key }}]"
                                x-model="counted['{{ $key }}']"
                                inputmode="decimal"
                                aria-label="Valor contado em {{ $label }}"
                                class="h-10 w-32 rounded-[8px] border border-input bg-background px-3 text-right text-sm font-semibold tabular-nums"
                            >
                        </td>
                        <td class="px-5 py-3 text-right font-semibold tabular-nums">
                            @if($hideExpected) — @else <span :class="diffClass(diff('{{ $key }}'))" x-text="fmt(diff('{{ $key }}'))"></span> @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
