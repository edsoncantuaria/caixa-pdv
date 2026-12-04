@extends('layouts.guest')

@section('title', 'Recuperar acesso · Point Of Sale')

@section('content')
<main class="mx-auto flex min-h-screen max-w-md flex-col justify-center px-4 py-10">
    <section class="rounded-[24px] border border-border bg-card p-6 shadow-sm">
        <h1 class="text-2xl font-extrabold tracking-tight">Recuperar acesso</h1>
        <p class="mt-1 text-sm text-muted-foreground">Informe seu e-mail cadastrado para receber as instruções de redefinição.</p>

        <form method="POST" action="{{ route('password.email') }}" class="mt-5 space-y-4">
            @csrf
            <div>
                <label for="email" class="block text-xs font-bold">E-mail</label>
                <input id="email" name="email" type="email" required class="mt-1 h-11 w-full rounded-[6px] border border-input bg-background px-3 text-sm">
            </div>
            <button type="submit" class="h-11 w-full rounded-[6px] bg-primary text-sm font-bold text-primary-foreground">
                Enviar instruções
            </button>
        </form>

        <p class="mt-5 text-center text-sm text-muted-foreground">
            <a href="{{ route('login') }}" class="font-bold text-primary-text hover:underline">Voltar para o login</a>
        </p>
    </section>
</main>
@endsection
