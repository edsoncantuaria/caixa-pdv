@extends('layouts.auth')

@section('title', 'Recuperar acesso · Point Of Sale')

@section('tape')
<div style="--tape:#F7F4EE" class="tape px-6 pt-6 pb-8 font-mono text-[13px] leading-6 text-[#171614] shadow-float">
    <div class="text-center font-bold">SEGUNDA VIA</div>
    <div class="text-center text-[#5E5A52]">Acesso à sua loja</div>
    <div class="my-3 border-t border-dashed border-[#CFC7B6]"></div>
    <div class="flex justify-between"><span>Pedido</span><span>e-mail</span></div>
    <div class="flex justify-between"><span>Link de redefinição</span><span>uso único</span></div>
    <div class="my-3 border-t border-dashed border-[#CFC7B6]"></div>
    <div class="text-center text-[#5E5A52]">Suas vendas e o caixa ficam como estão.</div>
</div>
@endsection

@section('aside-note')
O link chega por e-mail, vale por tempo limitado e só pode ser usado uma vez.
@endsection

@section('form')
<h1 class="text-3xl font-bold tracking-tight">Recuperar acesso</h1>
<p class="mt-2 text-sm text-muted-foreground">Informe o e-mail do cadastro. Se ele existir, enviamos as instruções de redefinição.</p>

<form method="POST" action="{{ route('password.email') }}" class="mt-8 space-y-5">
    @csrf
    <div>
        <label for="email" class="block text-sm font-semibold">E-mail</label>
        <input id="email" name="email" type="email" required autofocus autocomplete="email" class="mt-1.5 h-12 w-full rounded-[8px] border border-input bg-card px-3.5 text-base">
    </div>
    <button type="submit" class="h-12 w-full rounded-[8px] bg-primary text-base font-semibold text-primary-foreground transition hover:brightness-95">
        Enviar instruções
    </button>
</form>

<p class="mt-8 text-sm">
    <a href="{{ route('login') }}" class="font-semibold text-primary-text hover:underline">Voltar para entrar</a>
</p>
@endsection
