@extends('layouts.guest')

@section('title', 'Entrar · Point Of Sale')

@section('content')
<main class="mx-auto flex min-h-screen max-w-md flex-col justify-center px-4 py-10">
    <a href="{{ route('landing') }}" class="mb-6 flex items-center gap-3">
        <img src="/brand/mark-light.svg" alt="P.O.S." class="h-10 w-10 dark:hidden">
        <img src="/brand/mark-dark.svg" alt="P.O.S." class="hidden h-10 w-10 dark:block">
        <div>
            <div class="text-lg font-extrabold tracking-tight">Point Of Sale</div>
            <div class="text-xs text-muted-foreground">Caixa, vendas, estoque e recibos</div>
        </div>
    </a>

    <section class="rounded-[24px] border border-border bg-card p-6 shadow-sm">
        <h1 class="text-2xl font-extrabold tracking-tight">Entrar na sua loja</h1>
        <p class="mt-1 text-sm text-muted-foreground">Acesse o balcão com seu e-mail e senha.</p>

        @if($errors->any())
            <div class="mt-4 rounded-[12px] border border-destructive/30 bg-destructive/10 px-3.5 py-2.5 text-sm font-medium text-destructive" role="alert">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.attempt') }}" class="mt-5 space-y-4">
            @csrf
            <div>
                <label for="email" class="block text-xs font-bold">E-mail</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email" class="mt-1 h-11 w-full rounded-[6px] border border-input bg-background px-3 text-sm">
            </div>
            <div>
                <div class="flex items-center justify-between">
                    <label for="password" class="block text-xs font-bold">Senha</label>
                    <a href="{{ route('password.request') }}" class="text-xs font-semibold text-primary-text hover:underline">Esqueci a senha</a>
                </div>
                <input id="password" name="password" type="password" required autocomplete="current-password" class="mt-1 h-11 w-full rounded-[6px] border border-input bg-background px-3 text-sm">
            </div>

            @if(old('needs_totp'))
            <div>
                <label for="totp_code" class="block text-xs font-bold">Código do autenticador (6 dígitos)</label>
                <input id="totp_code" name="totp_code" type="text" inputmode="numeric" maxlength="6" required class="mt-1 h-11 w-full rounded-[6px] border border-input bg-background px-3 text-center text-base font-bold tracking-widest">
            </div>
            @endif

            <label class="flex items-center gap-2 text-xs font-medium text-muted-foreground">
                <input type="checkbox" name="remember" value="1" class="rounded-[4px] border-input">
                Manter conectado neste balcão
            </label>

            <button type="submit" class="h-11 w-full rounded-[6px] bg-primary text-sm font-bold text-primary-foreground transition hover:opacity-95">
                Entrar no balcão
            </button>
        </form>

        @if($hasDemo)
        <div class="mt-5 rounded-[16px] border border-border bg-muted/60 p-3.5 text-xs">
            <div class="font-bold text-foreground">Conta de exemplo carregada</div>
            <p class="mt-1 text-muted-foreground">Dono: <code class="font-bold text-foreground">dono@exemplo.test</code> · Senha: <code class="font-bold text-foreground">SenhaForte123!</code> · PINs: 1234 / 2345 / 3456.</p>
        </div>
        @endif

        <p class="mt-5 text-center text-sm text-muted-foreground">
            Ainda não tem conta? <a href="{{ route('register') }}" class="font-bold text-primary-text hover:underline">Criar loja grátis</a>
        </p>
    </section>

    <footer class="mt-6 text-center text-xs text-muted-foreground">
        feito por <a href="https://edsondev.com.br" target="_blank" rel="noopener" class="font-semibold text-primary-text underline">edsondev.com.br</a>
    </footer>
</main>
@endsection
