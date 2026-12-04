@extends('layouts.guest')

@section('title', 'Point Of Sale (P.O.S.) — Caixa aberto, venda rápida e fechamento sem susto')

@section('content')
<div class="min-h-screen bg-background text-foreground">
    {{-- Cabeçalho enxuto --}}
    <header class="sticky top-0 z-30 border-b border-border bg-card/90 backdrop-blur-md">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between px-4">
            <a href="{{ route('landing') }}" class="flex items-center gap-2.5">
                <img src="/brand/mark-light.svg" alt="P.O.S." class="h-9 w-9 dark:hidden">
                <img src="/brand/mark-dark.svg" alt="P.O.S." class="hidden h-9 w-9 dark:block">
                <span class="text-lg font-extrabold tracking-tight">Point Of Sale</span>
            </a>
            <nav aria-label="Navegação da página" class="hidden items-center gap-6 text-sm font-semibold text-muted-foreground md:flex">
                <a href="#como-funciona" class="hover:text-foreground">Como funciona</a>
                <a href="#plugavel" class="hover:text-foreground">Plugável</a>
                <a href="#duvidas" class="hover:text-foreground">Dúvidas</a>
            </nav>
            <div class="flex items-center gap-2.5">
                <a href="{{ route('login') }}" class="rounded-[6px] px-3 py-2 text-sm font-bold text-foreground hover:bg-muted">Entrar</a>
                <a href="{{ route('register') }}" class="inline-flex h-10 items-center rounded-[32px] bg-primary px-5 text-sm font-bold text-primary-foreground shadow-sm transition hover:opacity-95">
                    Criar minha loja
                </a>
            </div>
        </div>
    </header>

    {{-- Hero --}}
    <section class="mx-auto max-w-6xl px-4 pt-12 pb-16 lg:pt-16">
        <div class="mx-auto max-w-3xl text-center">
            <span class="inline-flex rounded-[32px] bg-primary/12 px-4 py-1.5 text-xs font-bold text-primary-text">
                PDV completo para loja pequena, MEI, feira, barbearia e ateliê
            </span>
            <h1 class="mt-5 text-4xl font-extrabold tracking-tight sm:text-5xl lg:text-[54px] lg:leading-[1.08]">
                O caixa rápido de quem vende no balcão — do primeiro troco ao fechamento.
            </h1>
            <p class="mx-auto mt-5 max-w-2xl text-base text-muted-foreground sm:text-lg">
                Você atende sem fila. O sistema baixa o estoque, gera o Pix e o recibo térmico ou PDF, confere o caixa centavo por centavo e ainda se conecta via API e webhooks ao resto do seu negócio.
            </p>
            <div class="mt-7 flex flex-wrap items-center justify-center gap-3">
                <a href="{{ route('register') }}" class="inline-flex h-12 items-center rounded-[32px] bg-primary px-7 text-sm font-extrabold text-primary-foreground shadow-sm transition hover:opacity-95">
                    Começar agora em 2 minutos
                </a>
                <a href="{{ route('login') }}" class="inline-flex h-12 items-center rounded-[32px] border border-input bg-card px-6 text-sm font-bold hover:bg-muted">
                    Entrar na loja de exemplo
                </a>
            </div>
            <p class="mt-4 text-xs text-muted-foreground">
                100% em português · Funciona no computador, tablet e celular (PWA) · Seus dados exportáveis a qualquer hora
            </p>
        </div>

        {{-- Moldura escura com prints reais do produto --}}
        <div class="mt-12 rounded-[32px] bg-foreground p-4 shadow-2xl sm:p-6 dark:border dark:border-border dark:bg-card">
            <div class="grid gap-4 lg:grid-cols-[1fr_240px]">
                <div class="overflow-hidden rounded-[20px] border border-border/30 bg-background">
                    @if(file_exists(public_path('landing/pdv-desktop.webp')))
                        <img src="/landing/pdv-desktop.webp" alt="Tela real de Venda rápida do Point Of Sale no computador" width="1440" height="900" class="w-full object-cover">
                    @else
                        <div class="flex aspect-[16/10] items-center justify-center p-8 text-center text-sm font-bold text-muted-foreground">
                            Tela real de Venda rápida (desktop) — execute o kit de capturas para atualizar a imagem.
                        </div>
                    @endif
                </div>
                <div class="hidden overflow-hidden rounded-[24px] border border-border/30 bg-background lg:block">
                    @if(file_exists(public_path('landing/pdv-mobile.webp')))
                        <img src="/landing/pdv-mobile.webp" alt="Tela real de Venda rápida do Point Of Sale no celular" width="390" height="844" class="h-full w-full object-cover object-top">
                    @else
                        <div class="flex h-full items-center justify-center p-4 text-center text-xs font-bold text-muted-foreground">
                            Celular (390 px)
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- Capítulos da jornada (verbo com ponto) --}}
    <section id="como-funciona" class="border-t border-border bg-card py-16">
        <div class="mx-auto max-w-6xl px-4">
            <div class="max-w-2xl">
                <h2 class="text-3xl font-extrabold tracking-tight">Cinco passos que acompanham o seu dia inteiro.</h2>
                <p class="mt-2 text-sm text-muted-foreground">Sem telas sobrando e sem jargão complicado. Cada parte do sistema tem um papel direto no balcão.</p>
            </div>

            <div class="mt-10 grid gap-5 md:grid-cols-2 lg:grid-cols-5">
                @foreach([
                    ['01', 'Abre.', 'Registre o fundo de troco inicial e defina o operador do turno com PIN rápido.'],
                    ['02', 'Vende.', 'Bipe o código de barras, dê desconto, receba em Pix + dinheiro e calcule o troco sem tirar a mão do teclado.'],
                    ['03', 'Emite.', 'Recibo em 58/80 mm, PDF A4 ou link público direto no WhatsApp do cliente — sem instalar app.'],
                    ['04', 'Fecha.', 'Conferência esperado × contado por forma de pagamento, sangria, suprimento e histórico imutável.'],
                    ['05', 'Conecta.', 'API REST /api/v1 com OpenAPI, tokens por escopo, webhooks assinados e drivers plugáveis.'],
                ] as [$num, $title, $desc])
                    <article class="rounded-[24px] border border-border bg-background p-5">
                        <span class="text-xs font-extrabold text-primary-text">{{ $num }}</span>
                        <h3 class="mt-2 text-2xl font-extrabold tracking-tight">{{ $title }}</h3>
                        <p class="mt-2 text-xs leading-relaxed text-muted-foreground">{{ $desc }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Por dentro: galeria de telas reais --}}
    @if(file_exists(public_path('landing/caixa-desktop.webp')))
    <section class="mx-auto max-w-6xl px-4 py-16">
        <div class="max-w-2xl">
            <h2 class="text-3xl font-extrabold tracking-tight">Por dentro do balcão</h2>
            <p class="mt-2 text-sm text-muted-foreground">Capturas reais do sistema rodando, com dados de exemplo.</p>
        </div>
        <div class="mt-8 grid gap-6 md:grid-cols-2">
            <figure class="overflow-hidden rounded-[24px] border border-border bg-card shadow-sm">
                <img src="/landing/caixa-desktop.webp" alt="Tela real de fechamento de caixa com conferência esperado versus contado" width="1440" height="900" loading="lazy" class="w-full">
                <figcaption class="p-4 text-xs font-bold text-muted-foreground">Fechamento de caixa com conferência por forma de pagamento</figcaption>
            </figure>
            <figure class="overflow-hidden rounded-[24px] border border-border bg-card shadow-sm">
                <img src="/landing/relatorios-desktop.webp" alt="Tela real de relatórios de faturamento, formas de pagamento e limite MEI" width="1440" height="900" loading="lazy" class="w-full">
                <figcaption class="p-4 text-xs font-bold text-muted-foreground">Relatórios por período, mais vendidos, diferenças e teto MEI</figcaption>
            </figure>
        </div>
    </section>
    @endif

    {{-- Plugável em tudo --}}
    <section id="plugavel" class="border-t border-border bg-card py-16">
        <div class="mx-auto max-w-6xl px-4">
            <div class="grid gap-8 lg:grid-cols-2 lg:items-center">
                <div class="space-y-4">
                    <span class="inline-flex rounded-[32px] bg-primary/12 px-3.5 py-1 text-xs font-bold text-primary-text">Arquitetura aberta</span>
                    <h2 class="text-3xl font-extrabold tracking-tight">Roda sozinho na sua loja ou embutido em outro sistema.</h2>
                    <p class="text-sm leading-relaxed text-muted-foreground">
                        Projetado para ser simples para o lojista e poderoso para desenvolvedores. Use como aplicação independente ou conecte a ERPs (como Bling), lojas virtuais e automações pela API REST versionada.
                    </p>
                    <ul class="space-y-2 text-sm">
                        <li class="font-semibold">· API REST <code class="text-primary-text">/api/v1</code> com OpenAPI 3.1 e tokens por escopo</li>
                        <li class="font-semibold">· Webhooks assinados (HMAC-SHA256) com idempotência e log de reenvio</li>
                        <li class="font-semibold">· Drivers plugáveis: impressora ESC/POS + gaveta, Pix BR Code, leitor HID/câmera, pontos de extensão fiscal e ERP</li>
                    </ul>
                    <div class="pt-2">
                        <a href="{{ route('api.docs') }}" class="inline-flex h-10 items-center rounded-[32px] border border-input bg-background px-5 text-xs font-bold hover:bg-muted">
                            Ver documentação da API v1 →
                        </a>
                    </div>
                </div>
                <div class="rounded-[24px] border border-border bg-background p-6 font-mono text-xs">
                    <div class="font-sans text-xs font-bold text-primary-text">POST /api/v1/sales</div>
                    <pre class="mt-3 overflow-x-auto leading-relaxed text-muted-foreground">Authorization: Bearer pos_live_...
Idempotency-Key: 9b4e2f10-3a2c-4f11

{
  "items": [{ "product_id": 1, "qty": 2 }],
  "payments": [
    { "method": "pix", "amount_cents": 1000 },
    { "method": "cash", "amount_cents": 300 }
  ]
}</pre>
                </div>
            </div>
        </div>
    </section>

    {{-- FAQ --}}
    <section id="duvidas" class="mx-auto max-w-4xl px-4 py-16">
        <h2 class="text-center text-3xl font-extrabold tracking-tight">Dúvidas frequentes</h2>
        <div class="mt-8 space-y-3">
            @foreach([
                ['O recibo gerado é nota fiscal (NFC-e)?', 'Não. O Point Of Sale emite comprovante interno de venda (recibo simples em 58/80 mm, PDF A4 e link público). O MEI é dispensado de emitir nota para consumidor final pessoa física pela Resolução CGSN nº 140/2018 (salvo se o cliente pedir ou venda para CNPJ). A emissão fiscal fica fora desta versão, com ponto de extensão documentado.'],
                ['Funciona se a internet da loja cair?', 'Sim. O app pode ser instalado no celular ou computador (PWA), mantém o catálogo em cache e guarda as vendas na fila local com chave de idempotência para sincronizar automaticamente quando a conexão voltar.'],
                ['Preciso comprar impressora específica?', 'Não. Você imprime em qualquer impressora térmica 58/80 mm ou comum pelo navegador, além de contar com gerador ESC/POS pronto (com comando de abertura de gaveta RJ12) e envio de recibo por WhatsApp.'],
                ['Meus dados ficam presos no sistema?', 'Nunca. Você pode importar catálogo por CSV, exportar relatórios em CSV/PDF, baixar todos os dados em JSON, fazer backup do banco SQLite ou apagar sua conta e todos os registros permanentemente.'],
            ] as [$q, $a])
                <details class="rounded-[20px] border border-border bg-card p-5 shadow-sm">
                    <summary class="cursor-pointer text-sm font-extrabold">{{ $q }}</summary>
                    <p class="mt-2.5 text-sm leading-relaxed text-muted-foreground">{{ $a }}</p>
                </details>
            @endforeach
        </div>
    </section>

    {{-- CTA final escuro --}}
    <section class="mx-auto max-w-6xl px-4 pb-16">
        <div class="rounded-[32px] bg-foreground px-6 py-12 text-center text-background sm:px-12 dark:border dark:border-border dark:bg-card dark:text-foreground">
            <h2 class="text-3xl font-extrabold tracking-tight">Abra seu caixa hoje com controle real.</h2>
            <p class="mx-auto mt-3 max-w-xl text-sm opacity-80">Crie sua loja em menos de 2 minutos, cadastre seus primeiros produtos e faça sua primeira venda com recibo.</p>
            <div class="mt-6 flex flex-wrap justify-center gap-3">
                <a href="{{ route('register') }}" class="inline-flex h-12 items-center rounded-[32px] bg-primary px-7 text-sm font-extrabold text-primary-foreground">Criar conta grátis</a>
                <a href="{{ route('login') }}" class="inline-flex h-12 items-center rounded-[32px] border border-border/30 px-6 text-sm font-bold">Entrar</a>
            </div>
        </div>
    </section>

    {{-- Rodapé --}}
    <footer class="border-t border-border bg-card py-8">
        <div class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-4 px-4 text-xs text-muted-foreground sm:flex-row">
            <div>
                <strong class="text-foreground">Point Of Sale (P.O.S.)</strong> · As telas desta página são do próprio sistema, com dados de uma conta de exemplo.
            </div>
            <div class="flex items-center gap-4">
                <a href="{{ route('api.docs') }}" class="hover:text-foreground">API v1</a>
                <a href="{{ route('health') }}" class="hover:text-foreground">/health</a>
                <span>feito por <a href="https://edsondev.com.br" target="_blank" rel="noopener" class="font-bold text-primary-text underline">edsondev.com.br</a></span>
            </div>
        </div>
    </footer>
</div>
@endsection
