Resumo do fechamento de caixa — {{ $register->store->name }}

Turno: #{{ $register->code }}
Aberto por: {{ $register->openedBy->name ?? '-' }} em {{ $register->opened_at->timezone(config('pos.timezone'))->format('d/m/Y H:i') }}
Fechado por: {{ $register->closedBy->name ?? '-' }} em {{ $register->closed_at?->timezone(config('pos.timezone'))->format('d/m/Y H:i') }}

Fundo de troco: {{ \App\Domain\Support\Money::format($register->opening_float_cents) }}
Dinheiro esperado: {{ \App\Domain\Support\Money::format((int) $register->expected_cash_cents) }}
Dinheiro contado: {{ \App\Domain\Support\Money::format((int) $register->counted_cash_cents) }}
Diferença total: {{ \App\Domain\Support\Money::format((int) $register->difference_cents) }}
@if($register->difference_reason)
Justificativa: {{ $register->difference_reason }}
@endif

Este aviso foi enviado automaticamente pelo Point Of Sale (P.O.S.).
