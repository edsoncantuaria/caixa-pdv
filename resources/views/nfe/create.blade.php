@extends('layouts.app')

@section('title', 'Entrada por NF-e · Point Of Sale')

@section('content')
<div class="mx-auto max-w-3xl space-y-5">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="text-sm font-semibold text-muted-foreground"><a href="{{ route('products.index') }}" class="hover:underline">Estoque</a> / Entrada por NF-e</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight">Entrada por NF-e</h1>
            <p class="mt-1 text-sm text-muted-foreground">Envie o XML da nota de compra do fornecedor para conferir os itens e dar entrada no estoque. O Point Of Sale não emite nota fiscal e não consulta a SEFAZ.</p>
        </div>
        <a href="{{ route('nfe.history') }}" class="inline-flex h-10 items-center rounded-[8px] border border-input bg-card px-4 text-sm font-semibold hover:bg-muted">Notas importadas</a>
    </div>

    <section class="rounded-[12px] border border-border bg-card p-5 shadow-soft sm:p-6">
        <form method="POST" action="{{ route('nfe.preview') }}" enctype="multipart/form-data" class="space-y-5">
            @csrf

            <div>
                <label for="xml_file" class="block text-sm font-semibold">Arquivo XML da NF-e</label>
                <input id="xml_file" name="xml_file" type="file" accept=".xml,text/xml,application/xml" class="mt-1.5 block w-full text-sm file:mr-3 file:h-10 file:rounded-[8px] file:border file:border-input file:bg-card file:px-4 file:text-sm file:font-semibold">
                <p class="mt-1.5 text-xs text-muted-foreground">Aceita NF-e (modelo 55) e NFC-e (modelo 65), com ou sem o envelope nfeProc. Tamanho máximo: 1 MB.</p>
            </div>

            <div>
                <label for="xml_text" class="block text-sm font-semibold">Ou cole o XML</label>
                <textarea id="xml_text" name="xml_text" rows="8" placeholder="Cole aqui o conteúdo do XML da NF-e" class="mt-1.5 w-full rounded-[8px] border border-input bg-background px-3.5 py-3 font-mono text-xs leading-relaxed">{{ old('xml_text') }}</textarea>
                <p class="mt-1.5 text-xs text-muted-foreground">Se você enviar um arquivo e também colar o XML, o arquivo enviado será usado.</p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <button type="submit" class="inline-flex h-11 items-center rounded-[8px] bg-primary px-5 text-sm font-semibold text-primary-foreground transition-[filter] hover:brightness-95">Ler XML e ver prévia</button>
                <a href="{{ route('nfe.example') }}" class="text-sm font-semibold text-foreground underline decoration-border underline-offset-4 hover:decoration-foreground">Baixar XML de exemplo</a>
            </div>
        </form>
    </section>

    <section class="rounded-[12px] border border-border bg-muted/30 p-5 text-sm text-muted-foreground">
        <h2 class="font-semibold text-foreground">Como funciona</h2>
        <ol class="mt-2 list-decimal space-y-1 pl-5">
            <li>Você envia o XML da nota de compra.</li>
            <li>O Point Of Sale lê a nota e mostra os itens para conferência.</li>
            <li>Você escolhe, item a item, se quer somar ao produto existente, criar um produto novo ou ignorar.</li>
            <li>Ao confirmar, o estoque é atualizado e a importação fica registrada no histórico.</li>
        </ol>
    </section>
</div>
@endsection
