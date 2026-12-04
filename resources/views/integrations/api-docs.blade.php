@extends('layouts.guest')

@section('title', 'API v1 e OpenAPI · Point Of Sale')

@section('content')
<main class="mx-auto max-w-4xl px-4 py-10 space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('landing') }}" class="flex items-center gap-3">
            <img src="/brand/mark-light.svg" alt="P.O.S." class="h-9 w-9 dark:hidden">
            <img src="/brand/mark-dark.svg" alt="P.O.S." class="hidden h-9 w-9 dark:block">
            <span class="text-lg font-extrabold tracking-tight">Point Of Sale · API v1</span>
        </a>
        <div class="flex gap-2">
            <a href="{{ route('api.v1.openapi') }}" class="inline-flex h-10 items-center rounded-[6px] border border-input bg-card px-4 text-xs font-bold">Baixar openapi.json</a>
            <a href="{{ route('login') }}" class="inline-flex h-10 items-center rounded-[32px] bg-primary px-5 text-xs font-bold text-primary-foreground">Abrir painel</a>
        </div>
    </div>

    <section class="rounded-[24px] border border-border bg-card p-6 shadow-sm space-y-4">
        <h1 class="text-2xl font-extrabold tracking-tight">Plugável em tudo via REST e Webhooks</h1>
        <p class="text-sm text-muted-foreground">
            Todos os valores monetários trafegam em <strong>centavos inteiros (BRL)</strong>. Autentique com <code>Authorization: Bearer pos_live_...</code> e use <code>Idempotency-Key</code> ao criar vendas para evitar duplicatas.
        </p>

        <div class="grid gap-3 sm:grid-cols-2">
            @foreach([
                ['GET', '/api/v1/me', 'Identifica loja e operador'],
                ['GET / POST', '/api/v1/products', 'Lista ou cria produtos (catalog:read/write)'],
                ['PATCH', '/api/v1/products/{id}/stock', 'Ajusta estoque com histórico'],
                ['GET', '/api/v1/cash-register/active', 'Turno aberto e resumo parcial (X)'],
                ['GET / POST', '/api/v1/sales', 'Lista ou cria venda com baixa atômica'],
                ['POST', '/api/v1/sales/{id}/cancel', 'Cancela venda e devolve estoque'],
                ['GET / POST', '/api/v1/webhooks', 'Gerencia webhooks assinados'],
                ['GET', '/api/v1/openapi.json', 'Especificação OpenAPI 3.1'],
            ] as [$verb, $path, $desc])
                <div class="rounded-[12px] border border-border bg-background p-3.5 text-xs">
                    <span class="rounded-[6px] bg-primary/12 px-2 py-0.5 font-extrabold text-primary-text">{{ $verb }}</span>
                    <code class="ml-2 font-bold">{{ $path }}</code>
                    <div class="mt-1.5 text-muted-foreground">{{ $desc }}</div>
                </div>
            @endforeach
        </div>

        <div class="rounded-[16px] bg-background p-4 text-xs">
            <div class="font-bold">Verificação de assinatura HMAC nos Webhooks</div>
            <pre class="mt-2 overflow-x-auto text-[11px] text-muted-foreground">X-POS-Event: sale.created
X-POS-Delivery: &lt;uuid&gt;
X-POS-Signature: sha256=HMAC_SHA256(raw_body, webhook_secret)</pre>
        </div>
    </section>
</main>
@endsection
