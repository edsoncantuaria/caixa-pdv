@extends('layouts.auth')

@section('title', 'Nova senha · Point Of Sale')

@section('tape')
<div style="--tape:#F7F4EE" class="tape px-6 pt-6 pb-8 font-mono text-[13px] leading-6 text-[#171614] shadow-float">
    <div class="text-center font-bold">NOVA SENHA</div>
    <div class="text-center text-[#5E5A52]">Acesso à sua loja</div>
    <div class="my-3 border-t border-dashed border-[#CFC7B6]"></div>
    <div class="flex justify-between"><span>Link</span><span>uso único</span></div>
    <div class="flex justify-between"><span>Manter conectado</span><span>desfeito</span></div>
    <div class="my-3 border-t border-dashed border-[#CFC7B6]"></div>
    <div class="text-center text-[#5E5A52]">Suas vendas e o caixa ficam como estão.</div>
</div>
@endsection

@section('aside-note')
Escolha uma senha que você não usa em outro lugar.
@endsection

@section('form')
<h1 class="text-3xl font-bold tracking-tight">Criar nova senha</h1>
<p class="mt-2 text-sm text-muted-foreground">Mínimo de 8 caracteres, com letras e números.</p>

@if($errors->any())
    <div class="mt-6 rounded-[8px] border border-destructive/30 bg-destructive/10 px-3.5 py-2.5 text-sm font-medium text-destructive" role="alert">
        <ul class="list-disc pl-4">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form method="POST" action="{{ route('password.update') }}" class="mt-8 space-y-5">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <div>
        <label for="email" class="block text-sm font-semibold">E-mail</label>
        <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required autocomplete="email" class="mt-1.5 h-12 w-full rounded-[8px] border border-input bg-card px-3.5 text-base">
    </div>
    <div>
        <label for="password" class="block text-sm font-semibold">Nova senha</label>
        <input id="password" name="password" type="password" required autofocus autocomplete="new-password" class="mt-1.5 h-12 w-full rounded-[8px] border border-input bg-card px-3.5 text-base">
    </div>
    <div>
        <label for="password_confirmation" class="block text-sm font-semibold">Confirmar nova senha</label>
        <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="mt-1.5 h-12 w-full rounded-[8px] border border-input bg-card px-3.5 text-base">
    </div>
    <button type="submit" class="h-12 w-full rounded-[8px] bg-primary text-base font-semibold text-primary-foreground transition hover:brightness-95">
        Salvar nova senha
    </button>
</form>
@endsection
