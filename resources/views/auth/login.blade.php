@extends('layouts.auth')

@section('title', 'Entrar · Point Of Sale')

@section('tape')
<div style="--tape:#F7F4EE" class="tape px-6 pt-6 pb-8 font-mono text-[13px] leading-6 text-[#171614] shadow-float">
    <div class="text-center font-bold">BOM DIA, BALCÃO</div>
    <div class="text-center text-[#5E5A52]">Abertura de turno</div>
    <div class="my-3 border-t border-dashed border-[#CFC7B6]"></div>
    <div class="flex justify-between"><span>Fundo de troco</span><span>R$ 200,00</span></div>
    <div class="flex justify-between"><span>Gaveta</span><span>conferida</span></div>
    <div class="flex justify-between"><span>Estoque</span><span>em dia</span></div>
    <div class="my-3 border-t border-dashed border-[#CFC7B6]"></div>
    <div class="flex items-baseline justify-between text-base font-bold"><span>PRIMEIRA VENDA</span><span class="text-[#9F2E12]">aguardando</span></div>
</div>
@endsection

@section('aside-note')
Seu caixa abre aqui. Venda, confira a gaveta e feche o dia sem diferença.
@endsection

@section('form')
<h1 class="text-3xl font-bold tracking-tight">Entrar na sua loja</h1>
<p class="mt-2 text-sm text-muted-foreground">Use o e-mail e a senha do seu cadastro.</p>

@if($errors->any())
    <div class="mt-6 rounded-[8px] border border-destructive/30 bg-destructive/10 px-3.5 py-2.5 text-sm font-medium text-destructive" role="alert">
        {{ $errors->first() }}
    </div>
@endif

<form method="POST" action="{{ route('login.attempt') }}" class="mt-8 space-y-5">
    @csrf
    <div>
        <label for="email" class="block text-sm font-semibold">E-mail</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email" class="mt-1.5 h-12 w-full rounded-[8px] border border-input bg-card px-3.5 text-base">
    </div>
    <div>
        <div class="flex items-center justify-between">
            <label for="password" class="block text-sm font-semibold">Senha</label>
            <a href="{{ route('password.request') }}" class="text-sm font-semibold text-primary-text hover:underline">Esqueci a senha</a>
        </div>
        <input id="password" name="password" type="password" required autocomplete="current-password" class="mt-1.5 h-12 w-full rounded-[8px] border border-input bg-card px-3.5 text-base">
    </div>

    @if(old('needs_totp'))
    <div>
        <label for="totp_code" class="block text-sm font-semibold">Código do autenticador (6 dígitos)</label>
        <input id="totp_code" name="totp_code" type="text" inputmode="numeric" maxlength="6" required autocomplete="one-time-code" class="mt-1.5 h-12 w-full rounded-[8px] border border-input bg-card px-3.5 text-center font-mono text-lg font-bold tracking-widest">
    </div>
    @endif

    <label class="flex items-center gap-2 text-sm text-muted-foreground">
        <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded-[4px] border-input accent-[var(--color-primary)]">
        Manter conectado neste balcão
    </label>

    <button type="submit" class="h-12 w-full rounded-[8px] bg-primary text-base font-semibold text-primary-foreground transition hover:brightness-95">
        Entrar no balcão
    </button>
</form>

<p class="mt-8 text-sm text-muted-foreground">
    Ainda não tem loja? <a href="{{ route('register') }}" class="font-semibold text-primary-text hover:underline">Criar minha loja</a>
</p>
@endsection
