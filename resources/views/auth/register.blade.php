@extends('layouts.guest')

@section('title', 'Criar conta · Point Of Sale')

@section('content')
<main class="mx-auto flex min-h-screen max-w-md flex-col justify-center px-4 py-10">
    <a href="{{ route('landing') }}" class="mb-6 flex items-center gap-3">
        <img src="/brand/mark-light.svg" alt="P.O.S." class="h-10 w-10 dark:hidden">
        <img src="/brand/mark-dark.svg" alt="P.O.S." class="hidden h-10 w-10 dark:block">
        <div>
            <div class="text-lg font-extrabold tracking-tight">Point Of Sale</div>
            <div class="text-xs text-muted-foreground">Comece a vender em menos de 2 minutos</div>
        </div>
    </a>

    <section class="rounded-[24px] border border-border bg-card p-6 shadow-sm">
        <h1 class="text-2xl font-extrabold tracking-tight">Criar sua loja</h1>
        <p class="mt-1 text-sm text-muted-foreground">Você entra como dono e pode adicionar operadores depois.</p>

        @if($errors->any())
            <div class="mt-4 rounded-[12px] border border-destructive/30 bg-destructive/10 px-3.5 py-2.5 text-sm font-medium text-destructive" role="alert">
                <ul class="list-disc pl-4">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('register.store') }}" class="mt-5 space-y-4">
            @csrf
            <div>
                <label for="store_name" class="block text-xs font-bold">Nome da loja ou negócio</label>
                <input id="store_name" name="store_name" type="text" value="{{ old('store_name') }}" required placeholder="Ex.: Barbearia Central ou Café da Praça" class="mt-1 h-11 w-full rounded-[6px] border border-input bg-background px-3 text-sm">
            </div>
            <div>
                <label for="name" class="block text-xs font-bold">Seu nome</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" required class="mt-1 h-11 w-full rounded-[6px] border border-input bg-background px-3 text-sm">
            </div>
            <div>
                <label for="email" class="block text-xs font-bold">E-mail</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required class="mt-1 h-11 w-full rounded-[6px] border border-input bg-background px-3 text-sm">
            </div>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label for="password" class="block text-xs font-bold">Senha (mín. 8, letras e números)</label>
                    <input id="password" name="password" type="password" required class="mt-1 h-11 w-full rounded-[6px] border border-input bg-background px-3 text-sm">
                </div>
                <div>
                    <label for="password_confirmation" class="block text-xs font-bold">Confirmar senha</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required class="mt-1 h-11 w-full rounded-[6px] border border-input bg-background px-3 text-sm">
                </div>
            </div>
            <div>
                <label for="pin" class="block text-xs font-bold">PIN rápido do balcão (opcional, 4 a 6 dígitos)</label>
                <input id="pin" name="pin" type="password" inputmode="numeric" maxlength="6" placeholder="Ex.: 1234" class="mt-1 h-11 w-full rounded-[6px] border border-input bg-background px-3 text-sm">
            </div>

            <button type="submit" class="h-11 w-full rounded-[6px] bg-primary text-sm font-bold text-primary-foreground transition hover:opacity-95">
                Criar conta e abrir meu balcão
            </button>
        </form>

        <p class="mt-5 text-center text-sm text-muted-foreground">
            Já tem conta? <a href="{{ route('login') }}" class="font-bold text-primary-text hover:underline">Entrar</a>
        </p>
    </section>
</main>
@endsection
