@extends('layouts.app')

@section('title', 'Comprovante '.$sale->formattedCode().' · Parcela '.$installment->label())

@section('content')
@php
    use App\Domain\Support\Money;
    use Illuminate\Support\Carbon;
    $paidAtBr = $installment->paid_at
        ? Carbon::parse($installment->paid_at)->timezone(config('pos.timezone'))->format('d/m/Y \à\s H:i')
        : '-';
    $dueBr = Carbon::parse($installment->due_date)->format('d/m/Y');
@endphp
<div class="mx-auto max-w-[720px]">
    <p class="no-print mb-3.5 flex flex-wrap items-center gap-4">
        <a href="{{ route('receivables.index') }}" class="text-[13px] font-bold text-muted-foreground hover:text-foreground">← Voltar para A receber</a>
        <a href="{{ route('receipts.show', $sale) }}" class="text-[13px] font-bold text-primary-text hover:underline">Abrir recibo da venda {{ $sale->formattedCode() }}</a>
    </p>

    <div class="flex justify-center">
        <section class="receipt w-full max-w-[480px] rounded-[16px] border border-border bg-card px-5 pb-7 pt-7 font-mono shadow-soft sm:px-8 sm:pt-8" aria-label="Comprovante de baixa de parcela" data-testid="installment-receipt">
            <h1 class="text-center font-sans text-[19px] font-extrabold tracking-tight">{{ $installment->store->name }}</h1>
            <p class="mt-2 text-center text-xs leading-relaxed text-muted-foreground">
                @if($installment->store->document){{ $installment->store->document }}<br>@endif
                {{ $installment->store->city }} · Comprovante de parcela — não é documento fiscal
            </p>

            <div class="my-4 border-t border-border"></div>

            <table class="w-full border-collapse text-[13px]">
                <tbody>
                    <tr><td class="py-1.5 text-muted-foreground">Venda</td><td class="py-1.5 text-right font-bold">{{ $sale->formattedCode() }}</td></tr>
                    @if($sale->customer_name)
                        <tr><td class="py-1.5 text-muted-foreground">Cliente</td><td class="py-1.5 text-right font-bold">{{ $sale->customer_name }}</td></tr>
                    @endif
                    <tr><td class="py-1.5 text-muted-foreground">Parcela</td><td class="py-1.5 text-right font-bold">{{ $installment->label() }}</td></tr>
                    <tr><td class="py-1.5 text-muted-foreground">Vencimento</td><td class="py-1.5 text-right tabular-nums">{{ $dueBr }}</td></tr>
                    <tr><td class="py-1.5 text-muted-foreground">Recebido em</td><td class="py-1.5 text-right tabular-nums">{{ $paidAtBr }}</td></tr>
                    <tr><td class="py-1.5 text-muted-foreground">Forma</td><td class="py-1.5 text-right font-bold">{{ $installment->salePayment?->displayLabel() ?? $installment->paidMethodLabel() }}</td></tr>
                    <tr><td class="py-1.5 text-muted-foreground">Operador</td><td class="py-1.5 text-right">{{ $installment->paidBy?->name ?? '-' }}</td></tr>
                    <tr class="border-t border-foreground font-sans text-lg font-extrabold">
                        <td class="pt-3">VALOR PAGO</td>
                        <td class="pt-3 text-right tabular-nums">{{ Money::format($installment->amount_cents) }}</td>
                    </tr>
                </tbody>
            </table>

            <div class="my-4 border-t border-border"></div>

            <table class="w-full border-collapse text-[13px]">
                <tbody>
                    <tr><td class="py-1">Total da venda</td><td class="py-1 text-right tabular-nums">{{ Money::format($sale->total_cents) }}</td></tr>
                    <tr><td class="py-1">Total já pago</td><td class="py-1 text-right tabular-nums">{{ Money::format($sale->netPaidCents()) }}</td></tr>
                    <tr class="font-bold"><td class="py-1">Resto a pagar</td><td class="py-1 text-right tabular-nums">{{ Money::format($sale->balance_cents) }}</td></tr>
                </tbody>
            </table>

            <p class="mt-4 text-center">
                @if($sale->isCompleted())
                    <span class="inline-flex items-center rounded-[999px] bg-success/10 px-3 py-1 font-sans text-xs font-extrabold tracking-[0.12em] text-success-text">VENDA QUITADA</span>
                @elseif($sale->isWrittenOff())
                    <span class="inline-flex items-center rounded-[999px] bg-destructive/10 px-3 py-1 font-sans text-xs font-extrabold tracking-[0.12em] text-destructive">PARCELA PAGA · VENDA ENCERRADA POR PERDA</span>
                @else
                    <span class="inline-flex items-center rounded-[999px] bg-warning/15 px-3 py-1 font-sans text-xs font-extrabold tracking-[0.12em] text-warning-text">PARCELA PAGA · SALDO RESTANTE</span>
                @endif
            </p>
        </section>
    </div>

    <div class="no-print mx-auto mt-6 flex max-w-[560px] flex-wrap items-center justify-center gap-2">
        <a href="{{ route('receivables.receipt.thermal', ['installment' => $installment, 'w' => 80]) }}" target="_blank" class="inline-flex min-h-12 items-center rounded-[12px] border border-input bg-card px-3.5 text-[13.5px] font-bold hover:bg-muted">Térmico 80 mm</a>
        <a href="{{ route('receivables.receipt.thermal', ['installment' => $installment, 'w' => 58]) }}" target="_blank" class="inline-flex min-h-12 items-center rounded-[12px] border border-input bg-card px-3.5 text-[13.5px] font-bold hover:bg-muted">58 mm</a>
        <a href="{{ route('receivables.receipt.pdf', $installment) }}" target="_blank" class="inline-flex min-h-12 items-center rounded-[12px] border border-input bg-card px-3.5 text-[13.5px] font-bold hover:bg-muted">PDF A4</a>
        <button type="button" onclick="window.print()" class="inline-flex min-h-12 items-center rounded-[12px] border border-input bg-card px-3.5 text-[13.5px] font-bold hover:bg-muted">Imprimir</button>
    </div>
</div>
@endsection
