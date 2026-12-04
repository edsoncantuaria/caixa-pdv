@extends('layouts.app')

@section('title', 'Primeiros passos · Point Of Sale')

@section('content')
<div class="mx-auto max-w-4xl space-y-6">
    <div>
        <h1 class="text-2xl font-bold tracking-tight">Deixe seu balcão pronto em 3 passos</h1>
        <p class="mt-1 text-sm text-muted-foreground">Em menos de 2 minutos você já consegue abrir o caixa e emitir o primeiro recibo.</p>
    </div>

    <div class="grid gap-5 lg:grid-cols-3">
        {{-- Passo 1 --}}
        <section class="rounded-[12px] border border-border bg-card p-6 shadow-soft">
            <div class="flex items-center justify-between">
                <span class="rounded-[999px] bg-primary/12 px-3 py-1 text-xs font-bold text-primary-text">Passo 1</span>
                <span class="text-xs font-bold text-success">{{ $store->city ? 'Pronto' : 'Pendente' }}</span>
            </div>
            <h2 class="mt-3 text-base font-bold">Dados da loja e Pix</h2>
            <form method="POST" action="{{ route('onboarding.store') }}" class="mt-4 space-y-3">
                @csrf
                <div>
                    <label for="ob_name" class="block text-sm font-semibold">Nome da loja</label>
                    <input id="ob_name" name="name" value="{{ $store->name }}" required class="mt-1 h-11 w-full rounded-[8px] border border-input bg-background px-3 text-sm">
                </div>
                @include('partials.document-field', ['id' => 'ob_doc', 'value' => $store->document, 'label' => 'CNPJ ou CPF da loja (opcional)', 'nameId' => 'ob_name', 'cityId' => 'ob_city'])
                <div>
                    <label for="ob_city" class="block text-sm font-semibold">Cidade</label>
                    <input id="ob_city" name="city" value="{{ $store->city }}" required class="mt-1 h-11 w-full rounded-[8px] border border-input bg-background px-3 text-sm">
                </div>
                <div>
                    <label for="ob_pix" class="block text-sm font-semibold">Chave Pix (opcional)</label>
                    <input id="ob_pix" name="pix_key" value="{{ $store->pix_key }}" placeholder="CPF, CNPJ, e-mail ou aleatória" class="mt-1 h-11 w-full rounded-[8px] border border-input bg-background px-3 text-sm">
                </div>
                <button type="submit" class="h-11 w-full rounded-[8px] border border-input bg-background text-sm font-semibold hover:bg-muted">
                    Salvar dados
                </button>
            </form>
        </section>

        {{-- Passo 2 --}}
        <section class="rounded-[12px] border border-border bg-card p-6 shadow-soft">
            <div class="flex items-center justify-between">
                <span class="rounded-[999px] bg-primary/12 px-3 py-1 text-xs font-bold text-primary-text">Passo 2</span>
                <span class="text-xs font-bold {{ $productsCount > 0 ? 'text-success' : 'text-warning' }}">{{ $productsCount }} cadastrado(s)</span>
            </div>
            <h2 class="mt-3 text-base font-bold">Primeiro produto</h2>
            <form method="POST" action="{{ route('onboarding.product') }}" class="mt-4 space-y-3">
                @csrf
                <div>
                    <label for="ob_prod" class="block text-sm font-semibold">Nome do produto</label>
                    <input id="ob_prod" name="name" required placeholder="Ex.: Café coado 200 ml" class="mt-1 h-11 w-full rounded-[8px] border border-input bg-background px-3 text-sm">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label for="ob_price" class="block text-sm font-semibold">Preço (R$)</label>
                        <input id="ob_price" name="price" required placeholder="7,50" class="mt-1 h-11 w-full rounded-[8px] border border-input bg-background px-3 text-sm">
                    </div>
                    <div>
                        <label for="ob_qty" class="block text-sm font-semibold">Estoque inicial</label>
                        <input id="ob_qty" name="stock_qty" type="number" min="0" value="20" required class="mt-1 h-11 w-full rounded-[8px] border border-input bg-background px-3 text-sm">
                    </div>
                </div>
                <button type="submit" class="h-11 w-full rounded-[8px] border border-input bg-background text-sm font-semibold hover:bg-muted">
                    Adicionar produto
                </button>
            </form>
        </section>

        {{-- Passo 3 --}}
        <section class="rounded-[12px] border border-border bg-card p-6 shadow-soft">
            <div class="flex items-center justify-between">
                <span class="rounded-[999px] bg-primary/12 px-3 py-1 text-xs font-bold text-primary-text">Passo 3</span>
                <span class="text-xs font-bold {{ $activeRegister ? 'text-success' : 'text-muted-foreground' }}">{{ $activeRegister ? 'Aberto' : 'Abrir agora' }}</span>
            </div>
            <h2 class="mt-3 text-base font-bold">Abrir caixa e vender</h2>
            <p class="mt-1 text-xs text-muted-foreground">Informe quanto há de troco na gaveta para começar o turno.</p>
            <form method="POST" action="{{ route('onboarding.finish') }}" class="mt-4 space-y-3">
                @csrf
                <div>
                    <label for="ob_float" class="block text-sm font-semibold">Fundo de troco (R$)</label>
                    <input id="ob_float" name="opening_float" value="100,00" class="mt-1 h-11 w-full rounded-[8px] border border-input bg-background px-3 text-sm font-bold">
                </div>
                <button type="submit" class="h-11 w-full rounded-[8px] bg-primary text-sm font-bold text-primary-foreground hover:brightness-95">
                    Ir para a Venda rápida
                </button>
            </form>
        </section>
    </div>
</div>
@endsection
