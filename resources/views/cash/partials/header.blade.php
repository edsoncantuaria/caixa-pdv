@php $tz = config('pos.timezone'); @endphp

<div class="flex flex-wrap items-end justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold tracking-tight">
            @if($active) Fechamento de caixa · Turno #{{ $active->code }} @else Caixa @endif
        </h1>
        <p class="mt-1 text-sm text-muted-foreground">
            {{ auth()->user()->store->name }} · Operador {{ auth()->user()->name }}@if($active) · Aberto às {{ $active->opened_at?->timezone($tz)->format('H:i') }}@endif
        </p>
    </div>
    @if($active)
        <a href="{{ route('pos.index') }}" class="inline-flex h-11 items-center rounded-[8px] border border-input bg-card px-4 text-sm font-semibold hover:bg-muted">Voltar à venda rápida</a>
    @endif
</div>
