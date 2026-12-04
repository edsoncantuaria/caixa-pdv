@extends('layouts.auth')

@section('title', 'Criar loja · Point Of Sale')

@section('tape')
<div style="--tape:#F7F4EE" class="tape px-6 pt-6 pb-8 font-mono text-[13px] leading-6 text-[#171614] shadow-float">
    <div class="text-center font-bold">SUA LOJA, PRIMEIRO DIA</div>
    <div class="text-center text-[#5E5A52]">Em menos de 2 minutos</div>
    <div class="my-3 border-t border-dashed border-[#CFC7B6]"></div>
    <div class="flex justify-between"><span>1. Conta do dono</span><span>feito</span></div>
    <div class="flex justify-between"><span>2. Produtos</span><span>CSV ou manual</span></div>
    <div class="flex justify-between"><span>3. Fundo de troco</span><span>R$ 0,00</span></div>
    <div class="flex justify-between"><span>4. Primeira venda</span><span>Pix ou dinheiro</span></div>
    <div class="my-3 border-t border-dashed border-[#CFC7B6]"></div>
    <div class="flex items-baseline justify-between text-base font-bold"><span>CUSTO</span><span class="text-[#0D6E48]">R$ 0,00</span></div>
</div>
@endsection

@section('aside-note')
Sem cartão. Seus dados ficam exportáveis em CSV e JSON, e você apaga a conta quando quiser.
@endsection

@section('form')
<h1 class="text-3xl font-bold tracking-tight">Criar sua loja</h1>
<p class="mt-2 text-sm text-muted-foreground">Você entra como dono e adiciona operadores depois.</p>

@if($errors->any())
    <div class="mt-6 rounded-[8px] border border-destructive/30 bg-destructive/10 px-3.5 py-2.5 text-sm font-medium text-destructive" role="alert">
        <ul class="list-disc pl-4">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form method="POST" action="{{ route('register.store') }}" class="mt-8 space-y-5">
    @csrf
    <div>
        <label for="store_name" class="block text-sm font-semibold">Nome da loja ou negócio</label>
        <input id="store_name" name="store_name" type="text" value="{{ old('store_name') }}" required autofocus autocomplete="organization" placeholder="Ex.: Barbearia Central" class="mt-1.5 h-12 w-full rounded-[8px] border border-input bg-card px-3.5 text-base">
    </div>
    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label for="name" class="block text-sm font-semibold">Seu nome</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" required autocomplete="name" class="mt-1.5 h-12 w-full rounded-[8px] border border-input bg-card px-3.5 text-base">
        </div>
        <div>
            <label for="email" class="block text-sm font-semibold">E-mail</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email" class="mt-1.5 h-12 w-full rounded-[8px] border border-input bg-card px-3.5 text-base">
        </div>
    </div>
    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label for="password" class="block text-sm font-semibold">Senha</label>
            <input id="password" name="password" type="password" required autocomplete="new-password" aria-describedby="pw-hint" class="mt-1.5 h-12 w-full rounded-[8px] border border-input bg-card px-3.5 text-base">
        </div>
        <div>
            <label for="password_confirmation" class="block text-sm font-semibold">Confirmar senha</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="mt-1.5 h-12 w-full rounded-[8px] border border-input bg-card px-3.5 text-base">
        </div>
    </div>
    <p id="pw-hint" class="-mt-2 text-xs text-muted-foreground">Mínimo de 8 caracteres, com letras e números.</p>
    <div>
        <label for="pin" class="block text-sm font-semibold">PIN rápido do balcão <span class="font-normal text-muted-foreground">(opcional)</span></label>
        <input id="pin" name="pin" type="password" inputmode="numeric" maxlength="6" autocomplete="off" placeholder="4 a 6 dígitos" class="mt-1.5 h-12 w-full rounded-[8px] border border-input bg-card px-3.5 text-base">
    </div>

    <button type="submit" class="h-12 w-full rounded-[8px] bg-primary text-base font-semibold text-primary-foreground transition hover:brightness-95">
        Criar conta e abrir meu balcão
    </button>
</form>

<p class="mt-8 text-sm text-muted-foreground">
    Já tem loja? <a href="{{ route('login') }}" class="font-semibold text-primary-text hover:underline">Entrar</a>
</p>
@endsection
