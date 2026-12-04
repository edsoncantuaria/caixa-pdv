@extends('layouts.app')

@section('title', 'Notas importadas · Point Of Sale')

@section('content')
@php use App\Domain\Support\Money; @endphp
<div class="space-y-5">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="text-sm font-semibold text-muted-foreground"><a href="{{ route('products.index') }}" class="hover:underline">Estoque</a> / <a href="{{ route('nfe.create') }}" class="hover:underline">Entrada por NF-e</a></p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight">Notas importadas</h1>
            <p class="mt-1 text-sm text-muted-foreground">Histórico de NF-e usadas para dar entrada no estoque desta loja.</p>
        </div>
        <a href="{{ route('nfe.create') }}" class="inline-flex h-10 items-center rounded-[8px] bg-primary px-4 text-sm font-semibold text-primary-foreground transition-[filter] hover:brightness-95">Nova entrada por NF-e</a>
    </div>

    <section class="overflow-hidden rounded-[12px] border border-border bg-card shadow-soft">
        @if($imports->isEmpty())
            <div class="px-6 py-14 text-center">
                <div class="text-base font-bold">Nenhuma NF-e importada</div>
                <p class="mt-1 text-sm text-muted-foreground">Quando você der entrada por XML, a nota ficará registrada aqui para evitar importação repetida.</p>
                <a href="{{ route('nfe.create') }}" class="mt-4 inline-flex h-10 items-center rounded-[8px] border border-input bg-card px-4 text-sm font-semibold hover:bg-muted">Importar primeira NF-e</a>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px] text-left text-sm">
                    <thead>
                        <tr class="border-b border-border bg-muted/50 text-xs text-muted-foreground">
                            <th class="px-4 py-3 font-semibold">Nota</th>
                            <th class="px-4 py-3 font-semibold">Fornecedor</th>
                            <th class="px-4 py-3 font-semibold">Chave de acesso</th>
                            <th class="px-4 py-3 text-right font-semibold">Itens</th>
                            <th class="px-4 py-3 text-right font-semibold">Total</th>
                            <th class="px-4 py-3 font-semibold">Importada em</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @foreach($imports as $import)
                            <tr>
                                <td class="px-4 py-3.5">
                                    <div class="font-semibold">NF-e {{ $import->number }}@if($import->series)<span class="font-normal text-muted-foreground"> / série {{ $import->series }}</span>@endif</div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="font-medium">{{ $import->issuer_name }}</div>
                                    @if($import->issuer_document)<div class="text-xs text-muted-foreground">{{ $import->issuer_document }}</div>@endif
                                </td>
                                <td class="px-4 py-3.5 font-mono text-xs text-muted-foreground">{{ implode(' ', str_split($import->access_key, 4)) }}</td>
                                <td class="px-4 py-3.5 text-right tabular-nums">{{ $import->items_count }}</td>
                                <td class="px-4 py-3.5 text-right font-semibold tabular-nums">{{ Money::format($import->total_cents) }}</td>
                                <td class="px-4 py-3.5 text-muted-foreground">
                                    {{ $import->imported_at?->format('d/m/Y H:i') }}
                                    @if($import->user)<div class="text-xs">por {{ $import->user->name }}</div>@endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($imports->hasPages())<div class="border-t border-border px-5 py-3">{{ $imports->links() }}</div>@endif
        @endif
    </section>
</div>
@endsection
