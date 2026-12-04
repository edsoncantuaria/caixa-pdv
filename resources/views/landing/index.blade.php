@extends('layouts.guest')

@section('title', 'Point Of Sale (P.O.S.) — Passe a venda. Feche o caixa sem diferença.')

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
                <a href="#balcao" class="hover:text-foreground">Balcão</a>
                <a href="#fechamento" class="hover:text-foreground">Fechamento</a>
                <a href="#plugavel" class="hover:text-foreground">API v1</a>
                <a href="#duvidas" class="hover:text-foreground">Dúvidas</a>
            </nav>
            <div class="flex items-center gap-2.5">
                <a href="{{ route('login') }}" class="rounded-[6px] px-3 py-2 text-sm font-bold text-foreground hover:bg-muted">Entrar</a>
                <a href="{{ route('register') }}" class="inline-flex h-10 items-center rounded-[6px] bg-primary px-4 text-sm font-bold text-primary-foreground shadow-sm transition hover:opacity-95">
                    Criar loja
                </a>
            </div>
        </div>
    </header>

    {{-- Bloco 1: Abertura assimétrica 42/58 — Terminal de venda como protagonista interativo --}}
    <section id="balcao" class="mx-auto max-w-6xl px-4 pt-10 pb-16 lg:pt-14">
        <div class="grid items-start gap-10 lg:grid-cols-[420px_1fr] lg:items-center">
            <div class="space-y-5">
                <h1 class="text-4xl font-extrabold tracking-tight sm:text-5xl lg:leading-[1.06]">
                    Passe a venda. Feche o caixa sem diferença.
                </h1>
                <p class="text-base leading-relaxed text-muted-foreground">
                    PDV feito para balcão de verdade: abertura com fundo de troco, venda rápida no teclado ou toque, estoque que baixa na hora, recibo térmico ou WhatsApp e conferência centavo por centavo no fim do dia.
                </p>
                <div class="flex flex-wrap items-center gap-3 pt-1">
                    <a href="{{ route('register') }}" class="inline-flex h-12 items-center rounded-[6px] bg-primary px-6 text-sm font-extrabold text-primary-foreground shadow-sm transition hover:opacity-95">
                        Criar minha loja grátis
                    </a>
                    <a href="{{ route('login') }}" class="inline-flex h-12 items-center rounded-[6px] border border-input bg-card px-5 text-sm font-bold hover:bg-muted">
                        Abrir conta de exemplo
                    </a>
                </div>
                <p class="text-xs text-muted-foreground">
                    100% em português · Roda no navegador e como PWA offline · Sem cartão, sem prender seus dados
                </p>
            </div>

            {{-- Balcão interativo de exemplo (funciona de verdade na página) --}}
            <div x-data="landingCounter" class="rounded-[24px] border border-border bg-card p-5 shadow-lg sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-border pb-3">
                    <div>
                        <div class="text-xs font-bold text-primary-text">Exemplo interativo · nada é enviado</div>
                        <h2 class="text-base font-extrabold tracking-tight">Toque nos itens para simular uma venda</h2>
                    </div>
                    <button type="button" x-show="cart.length > 0" @click="clear()" class="text-xs font-bold text-destructive hover:underline">Limpar sacola</button>
                </div>

                <div class="mt-4 grid grid-cols-2 gap-2.5">
                    <template x-for="item in catalog" :key="item.id">
                        <button type="button" @click="add(item)" class="flex items-center justify-between rounded-[12px] border border-border bg-background px-3.5 py-3 text-left transition hover:border-primary active:scale-[0.99]">
                            <div class="min-w-0 pr-2">
                                <div class="truncate text-xs font-bold text-foreground" x-text="item.name"></div>
                                <div class="mt-0.5 text-xs font-extrabold text-primary-text tabular-nums" x-text="window.formatBrl(item.price)"></div>
                            </div>
                            <span class="rounded-[6px] bg-primary/12 px-2 py-0.5 text-xs font-extrabold text-primary-text">+</span>
                        </button>
                    </template>
                </div>

                {{-- Sacola ao vivo --}}
                <div class="mt-4 rounded-[16px] border border-border bg-background p-3.5">
                    <div x-show="cart.length === 0" class="py-3 text-center text-xs text-muted-foreground">
                        Clique em um produto acima para montar a sacola.
                    </div>
                    <ul class="space-y-2 text-xs" x-show="cart.length > 0">
                        <template x-for="(line, idx) in cart" :key="line.id">
                            <li class="flex items-center justify-between gap-2">
                                <span class="font-bold"><span x-text="line.qty"></span>× <span x-text="line.name"></span></span>
                                <div class="flex items-center gap-2">
                                    <span class="font-extrabold tabular-nums" x-text="window.formatBrl(line.price * line.qty)"></span>
                                    <button type="button" @click="dec(idx)" aria-label="Remover uma unidade" class="rounded-[6px] border border-input bg-card px-2 py-0.5 text-xs font-bold">−</button>
                                </div>
                            </li>
                        </template>
                    </ul>

                    <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-border pt-3">
                        <div class="flex gap-1.5">
                            <button type="button" @click="method = 'cash'" :class="method === 'cash' ? 'border-primary bg-primary/12 text-primary-text' : 'border-border bg-card text-foreground'" class="rounded-[6px] border px-3 py-1.5 text-xs font-bold">Dinheiro</button>
                            <button type="button" @click="method = 'pix'" :class="method === 'pix' ? 'border-primary bg-primary/12 text-primary-text' : 'border-border bg-card text-foreground'" class="rounded-[6px] border px-3 py-1.5 text-xs font-bold">Pix</button>
                            <template x-if="method === 'cash'">
                                <div class="flex gap-1">
                                    <button type="button" @click="receivedCents = 2000" class="rounded-[6px] border border-border bg-card px-2 py-1.5 text-[11px] font-bold">R$ 20</button>
                                    <button type="button" @click="receivedCents = 5000" class="rounded-[6px] border border-border bg-card px-2 py-1.5 text-[11px] font-bold">R$ 50</button>
                                </div>
                            </template>
                        </div>
                        <div class="text-right">
                            <span class="text-xs text-muted-foreground">Total</span>
                            <span class="ml-2 text-lg font-extrabold tabular-nums" x-text="window.formatBrl(totalCents)"></span>
                        </div>
                    </div>
                </div>

                {{-- Faixa de troco em número grande --}}
                <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-[16px] bg-primary px-5 py-4 text-primary-foreground">
                    <div>
                        <div class="text-xs font-bold" x-text="method === 'cash' ? 'Troco calculado (recebido ' + window.formatBrl(receivedCents) + ')' : 'Pagamento exato via Pix'"></div>
                        <div class="text-xs">Baixa automática no estoque e recibo em 1 clique</div>
                    </div>
                    <div class="text-3xl font-extrabold tracking-tight tabular-nums" x-text="window.formatBrl(changeCents)"></div>
                </div>
            </div>
        </div>
    </section>

    {{-- Bloco 2: Fechamento do dia como fita térmica em escala real + números grandes --}}
    <section id="fechamento" class="border-t border-border bg-card py-16">
        <div class="mx-auto max-w-6xl px-4">
            <div class="max-w-2xl">
                <h2 class="text-3xl font-extrabold tracking-tight">Fechamento do dia na ponta do centavo</h2>
                <p class="mt-2 text-sm text-muted-foreground">
                    Sem planilha no fim do expediente. O sistema soma vendas, sangrias e suprimentos e compara com o valor contado na gaveta — travando o turno no histórico.
                </p>
            </div>

            <div class="mt-10 grid items-start gap-8 lg:grid-cols-[340px_1fr]">
                {{-- Fita térmica em escala real --}}
                <div class="mx-auto w-full max-w-[340px] rounded-[12px] border border-border bg-background p-5 font-mono text-xs shadow-sm">
                    <div class="text-center font-bold">CAFÉ HORIZONTE (EXEMPLO)</div>
                    <div class="text-center text-[11px] text-muted-foreground">Extrato de Fechamento · Turno #14</div>
                    <div class="my-3 border-t border-dashed border-border"></div>
                    <div class="space-y-1.5 tabular-nums">
                        <div class="flex justify-between"><span>Fundo de troco</span><span>R$ 150,00</span></div>
                        <div class="flex justify-between"><span>Vendas em dinheiro</span><span>R$ 620,00</span></div>
                        <div class="flex justify-between"><span>Vendas em Pix e cartão</span><span>R$ 800,00</span></div>
                        <div class="flex justify-between"><span>Suprimento</span><span>R$ 50,00</span></div>
                        <div class="flex justify-between text-destructive"><span>Sangria (cofre)</span><span>- R$ 200,00</span></div>
                    </div>
                    <div class="my-3 border-t border-dashed border-border"></div>
                    <div class="flex justify-between font-bold tabular-nums">
                        <span>Esperado na gaveta</span><span>R$ 620,00</span>
                    </div>
                    <div class="mt-1 flex justify-between font-bold tabular-nums">
                        <span>Contado na gaveta</span><span>R$ 620,00</span>
                    </div>
                    <div class="mt-2 flex justify-between text-sm font-extrabold text-success tabular-nums">
                        <span>Diferença</span><span>R$ 0,00</span>
                    </div>
                    <div class="my-3 border-t border-dashed border-border"></div>
                    <div class="text-center text-[11px] text-muted-foreground">Comprovante interno — não é documento fiscal</div>
                </div>

                {{-- Números grandes + prints reais do sistema --}}
                <div class="space-y-6">
                    <div class="grid gap-4 sm:grid-cols-3">
                        <div class="rounded-[20px] border border-border bg-background p-5">
                            <div class="text-xs font-bold text-muted-foreground">Esperado na gaveta</div>
                            <div class="mt-2 text-3xl font-extrabold tracking-tight tabular-nums">R$ 620,00</div>
                            <div class="mt-1 text-xs text-muted-foreground">Fundo + dinheiro − sangrias</div>
                        </div>
                        <div class="rounded-[20px] border border-border bg-background p-5">
                            <div class="text-xs font-bold text-muted-foreground">Contado no fechamento</div>
                            <div class="mt-2 text-3xl font-extrabold tracking-tight tabular-nums">R$ 620,00</div>
                            <div class="mt-1 text-xs text-muted-foreground">Com modo cego opcional</div>
                        </div>
                        <div class="rounded-[20px] border border-border bg-background p-5">
                            <div class="text-xs font-bold text-muted-foreground">Diferença apurada</div>
                            <div class="mt-2 text-3xl font-extrabold tracking-tight text-success tabular-nums">R$ 0,00</div>
                            <div class="mt-1 text-xs text-muted-foreground">Justificativa obrigatória se divergir</div>
                        </div>
                    </div>

                    @if(file_exists(public_path('landing/pdv-desktop.webp')))
                    <div class="grid gap-4 sm:grid-cols-2">
                        <figure class="overflow-hidden rounded-[20px] border border-border bg-background">
                            <img src="/landing/pdv-desktop.webp" alt="Captura real da tela de Venda rápida do Point Of Sale" width="1440" height="900" loading="lazy" class="w-full">
                            <figcaption class="px-4 py-2.5 text-xs font-bold text-muted-foreground">Tela real: Venda rápida com pagamento misto</figcaption>
                        </figure>
                        <figure class="overflow-hidden rounded-[20px] border border-border bg-background">
                            <img src="/landing/relatorios-desktop.webp" alt="Captura real da tela de Relatórios do Point Of Sale" width="1440" height="900" loading="lazy" class="w-full">
                            <figcaption class="px-4 py-2.5 text-xs font-bold text-muted-foreground">Tela real: Relatórios, estoque baixo e limite MEI</figcaption>
                        </figure>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- Bloco 3: Plugável em tudo (bloco técnico único, contraste forte) --}}
    <section id="plugavel" class="mx-auto max-w-6xl px-4 py-16">
        <div class="rounded-[28px] bg-foreground p-6 text-background sm:p-10 dark:border dark:border-border dark:bg-card dark:text-foreground">
            <div class="grid gap-8 lg:grid-cols-2 lg:items-center">
                <div class="space-y-4">
                    <div class="text-xs font-bold opacity-80">Plugável em tudo</div>
                    <h2 class="text-3xl font-extrabold tracking-tight">Use sozinho no balcão ou conecte via API v1 e webhooks.</h2>
                    <p class="text-sm leading-relaxed opacity-85">
                        Tokens pessoais por escopo, idempotência por cabeçalho, webhooks assinados com HMAC-SHA256 e drivers desacoplados para impressora ESC/POS com abertura de gaveta, Pix BR Code e pontos de extensão para ERP (Bling) e fiscal.
                    </p>
                    <div class="flex flex-wrap gap-3 pt-1">
                        <a href="{{ route('api.docs') }}" class="inline-flex h-10 items-center rounded-[6px] bg-primary px-5 text-xs font-extrabold text-primary-foreground">
                            Ler documentação da API v1
                        </a>
                        <a href="{{ route('api.v1.openapi') }}" class="inline-flex h-10 items-center rounded-[6px] border border-border/30 px-4 text-xs font-bold">
                            openapi.json
                        </a>
                    </div>
                </div>
                <div class="rounded-[16px] border border-border/20 bg-background/10 p-5 font-mono text-xs leading-relaxed">
                    <div class="font-bold opacity-90">POST /api/v1/sales</div>
                    <pre class="mt-2 overflow-x-auto opacity-90">Authorization: Bearer pos_live_...
Idempotency-Key: 9b4e2f10-3a2c-4f11
X-POS-Signature: sha256=...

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

    {{-- Bloco 4: 3 dúvidas diretas em 3 colunas (sem acordeão nem CTA escuro repetido) --}}
    <section id="duvidas" class="mx-auto max-w-6xl px-4 pb-16">
        <div class="rounded-[24px] border border-border bg-card p-6 sm:p-8">
            <h2 class="text-2xl font-extrabold tracking-tight">Antes de abrir seu caixa</h2>
            <div class="mt-6 grid gap-6 md:grid-cols-3">
                <div>
                    <h3 class="text-sm font-extrabold">O recibo é nota fiscal?</h3>
                    <p class="mt-1.5 text-xs leading-relaxed text-muted-foreground">
                        Não. Emite comprovante interno de venda (58/80 mm, PDF A4 e link WhatsApp). Pela Resolução CGSN nº 140/2018, o MEI é dispensado de nota para pessoa física salvo se o cliente exigir. A emissão fiscal fica fora desta versão, com interface extensível documentada.
                    </p>
                </div>
                <div>
                    <h3 class="text-sm font-extrabold">Funciona sem internet e com leitor?</h3>
                    <p class="mt-1.5 text-xs leading-relaxed text-muted-foreground">
                        Sim. Instala como PWA no celular ou computador, lê código de barras por leitor USB ou câmera e guarda vendas na fila offline para sincronizar sem duplicar quando a conexão voltar.
                    </p>
                </div>
                <div>
                    <h3 class="text-sm font-extrabold">Posso levar meus dados embora?</h3>
                    <p class="mt-1.5 text-xs leading-relaxed text-muted-foreground">
                        Sempre. Importe produtos por CSV, exporte vendas e estoque em CSV/PDF, baixe todos os dados em JSON, faça backup SQLite consistente ou apague sua conta permanentemente.
                    </p>
                </div>
            </div>
        </div>
    </section>

    {{-- Rodapé limpo --}}
    <footer class="border-t border-border bg-card py-7">
        <div class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-3 px-4 text-xs text-muted-foreground sm:flex-row">
            <div>
                <strong class="text-foreground">Point Of Sale (P.O.S.)</strong> · As telas exibidas são capturas reais do sistema rodando com dados de exemplo.
            </div>
            <div class="flex items-center gap-4">
                <a href="{{ route('register') }}" class="font-bold text-primary-text hover:underline">Criar loja</a>
                <a href="{{ route('api.docs') }}" class="hover:text-foreground">API v1</a>
                <span>feito por <a href="https://edsondev.com.br" target="_blank" rel="noopener" class="font-bold text-primary-text underline">edsondev.com.br</a></span>
            </div>
        </div>
    </footer>
</div>
@endsection
