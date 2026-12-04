@extends('layouts.guest')

@section('title', 'Point Of Sale (P.O.S.) — Passe a venda. Feche o caixa sem diferença.')

@section('content')
<div class="min-h-screen bg-background text-foreground">

    {{-- Hero em tinta: a fita de caixa é o protagonista e funciona de verdade --}}
    <section id="balcao" class="bg-rail text-rail-foreground">
        <header class="mx-auto flex h-16 max-w-6xl items-center justify-between px-4">
            <a href="{{ route('landing') }}" class="flex items-center gap-2.5">
                <img src="/brand/mark-light.svg" alt="P.O.S." class="h-9 w-9">
                <span class="text-lg font-bold tracking-tight">Point Of Sale</span>
            </a>
            <nav aria-label="Navegação da página" class="hidden items-center gap-7 text-sm font-medium text-rail-muted md:flex">
                <a href="#fechamento" class="hover:text-rail-foreground">O dia na fita</a>
                <a href="#plugavel" class="hover:text-rail-foreground">API e drivers</a>
                <a href="#limites" class="hover:text-rail-foreground">O que não faz</a>
            </nav>
            <div class="flex items-center gap-2">
                <a href="{{ route('login') }}" class="rounded-[8px] px-3 py-2 text-sm font-semibold hover:bg-white/10">Entrar</a>
                <a href="{{ route('register') }}" class="inline-flex h-10 items-center rounded-[8px] bg-primary px-4 text-sm font-semibold text-primary-foreground hover:brightness-95">Criar loja</a>
            </div>
        </header>

        <div class="mx-auto grid max-w-6xl items-center gap-12 px-4 pt-10 pb-20 lg:grid-cols-[1fr_400px] lg:pt-16 lg:pb-24">
            <div>
                <p class="font-mono text-xs text-rail-muted">PDV para loja pequena, MEI, feira, barbearia e ateliê</p>
                <h1 class="mt-4 text-5xl leading-[1.02] font-bold tracking-tight sm:text-6xl">
                    Passe a venda.<br>Feche o caixa<br><span class="text-[#F08A6C]">sem diferença.</span>
                </h1>
                <p class="mt-6 max-w-xl text-lg leading-relaxed text-rail-muted">
                    Abertura com fundo de troco, venda no teclado ou no toque, estoque que baixa sozinho e uma conferência que mostra a diferença na hora. Recibo em 58 ou 80 mm, PDF e link de WhatsApp.
                </p>
                <div class="mt-8 flex flex-wrap items-center gap-3">
                    <a href="{{ route('register') }}" class="inline-flex h-12 items-center rounded-[8px] bg-primary px-6 text-sm font-semibold text-primary-foreground hover:brightness-95">Criar minha loja</a>
                    <a href="{{ route('login') }}" class="inline-flex h-12 items-center rounded-[8px] border border-white/20 px-5 text-sm font-semibold hover:bg-white/10">Entrar na loja de exemplo</a>
                </div>
                <p class="mt-5 text-sm text-rail-muted">Em português. Roda no navegador e como PWA, inclusive offline. Seus dados saem quando você quiser.</p>
            </div>

            {{-- A fita viva: toque nos itens e veja a conta, o troco e a baixa --}}
            <div x-data="landingCounter" class="mx-auto w-full max-w-[400px]">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <p class="text-xs font-medium text-rail-muted">Exemplo interativo. Nada é enviado.</p>
                    <button type="button" x-show="cart.length > 0" @click="clear()" class="text-xs font-semibold text-[#F08A6C] hover:underline" style="display:none">Limpar</button>
                </div>

                <div class="mb-4 grid grid-cols-2 gap-2">
                    <template x-for="item in catalog" :key="item.id">
                        <button type="button" @click="add(item)" class="rounded-[8px] border border-white/15 bg-white/5 px-3 py-2.5 text-left transition hover:border-[#F08A6C] hover:bg-white/10 active:scale-[0.99]">
                            <span class="block truncate text-sm font-medium" x-text="item.name"></span>
                            <span class="block text-sm font-bold text-[#F08A6C] tabular-nums" x-text="window.formatBrl(item.price)"></span>
                        </button>
                    </template>
                </div>

                <div style="--tape:#F7F4EE" class="tape relative px-6 pt-6 pb-8 font-mono text-[13px] leading-6 text-[#171614]">
                    <div class="text-center">
                        <div class="font-bold">CAFÉ HORIZONTE (EXEMPLO)</div>
                        <div class="text-[#5E5A52]">Recibo de venda · comprovante interno</div>
                    </div>
                    <div class="my-3 border-t border-dashed border-[#CFC7B6]"></div>

                    <p x-show="cart.length === 0" class="py-3 text-center text-[#5E5A52]">Toque num item acima para começar.</p>
                    <ul x-show="cart.length > 0" class="space-y-1">
                        <template x-for="(line, idx) in cart" :key="line.id">
                            <li class="flex items-center justify-between gap-2">
                                <span class="truncate"><span x-text="line.qty"></span>× <span x-text="line.name"></span></span>
                                <span class="flex shrink-0 items-center gap-2">
                                    <span class="tabular-nums" x-text="window.formatBrl(line.price * line.qty)"></span>
                                    <button type="button" @click="dec(idx)" aria-label="Remover uma unidade" class="flex h-6 w-6 items-center justify-center rounded-[4px] border border-[#CFC7B6] text-xs font-bold hover:bg-[#EFEAE0]">−</button>
                                </span>
                            </li>
                        </template>
                    </ul>

                    <div class="my-3 border-t border-dashed border-[#CFC7B6]"></div>
                    <div class="flex items-baseline justify-between text-base font-bold">
                        <span>TOTAL</span>
                        <span class="tabular-nums" x-text="window.formatBrl(totalCents)"></span>
                    </div>

                    <div class="mt-3 flex flex-wrap items-center gap-1.5 font-sans text-xs">
                        <button type="button" @click="method = 'cash'" :class="method === 'cash' ? 'bg-[#171614] text-[#F7F4EE]' : 'border border-[#CFC7B6]'" class="h-8 rounded-[6px] px-3 font-semibold">Dinheiro</button>
                        <button type="button" @click="method = 'pix'" :class="method === 'pix' ? 'bg-[#171614] text-[#F7F4EE]' : 'border border-[#CFC7B6]'" class="h-8 rounded-[6px] px-3 font-semibold">Pix</button>
                        <template x-if="method === 'cash'">
                            <span class="ml-auto flex gap-1.5">
                                <button type="button" @click="receivedCents = 2000" class="h-8 rounded-[6px] border border-[#CFC7B6] px-2.5 font-semibold">R$ 20</button>
                                <button type="button" @click="receivedCents = 5000" class="h-8 rounded-[6px] border border-[#CFC7B6] px-2.5 font-semibold">R$ 50</button>
                            </span>
                        </template>
                    </div>

                    <div class="mt-4 rounded-[6px] bg-[#C43E1C] px-4 py-3 font-sans text-white">
                        <div class="text-xs font-medium" x-text="method === 'cash' ? 'Troco (recebido ' + window.formatBrl(receivedCents) + ')' : 'Pix: valor exato, sem troco'"></div>
                        <div class="text-3xl font-bold tracking-tight tabular-nums" x-text="window.formatBrl(changeCents)"></div>
                    </div>
                    <p class="mt-3 text-center text-[11px] text-[#5E5A52]">Baixa no estoque e recibo em um clique</p>
                </div>
            </div>
        </div>
    </section>

    {{-- O dia numa fita: abertura, vendas e fechamento, com uma diferença explicada --}}
    <section id="fechamento" class="mx-auto max-w-6xl px-4 py-20">
        <div class="max-w-2xl">
            <h2 class="text-3xl font-bold tracking-tight sm:text-4xl">O dia inteiro numa fita só.</h2>
            <p class="mt-3 text-base leading-relaxed text-muted-foreground">
                Abriu com troco, vendeu, tirou dinheiro para o cofre, contou no fim. O P.O.S. soma tudo, mostra a diferença e trava o turno no histórico. Nada de planilha no fim do expediente.
            </p>
        </div>

        <div class="mt-12 grid items-start gap-10 md:grid-cols-3">
            <article aria-label="Abertura" class="tape relative bg-card px-6 pt-6 pb-8 font-mono text-[13px] leading-6 shadow-soft">
                <div class="text-xs font-bold text-primary-text">08:00 · ABERTURA</div>
                <div class="my-2 border-t border-dashed border-input"></div>
                <div class="flex justify-between"><span>Turno</span><span>#2</span></div>
                <div class="flex justify-between"><span>Operador</span><span>Marina Costa</span></div>
                <div class="flex justify-between"><span>Fundo de troco</span><span>R$ 200,00</span></div>
                <div class="my-2 border-t border-dashed border-input"></div>
                <p class="font-sans text-sm text-muted-foreground">Contou o troco da gaveta, registrou e abriu. Vendas e recibos liberados.</p>
            </article>

            <article aria-label="Durante o dia" class="tape relative bg-card px-6 pt-6 pb-8 font-mono text-[13px] leading-6 shadow-soft md:mt-10">
                <div class="text-xs font-bold text-primary-text">DURANTE O DIA</div>
                <div class="my-2 border-t border-dashed border-input"></div>
                <div class="flex justify-between"><span>Vendas</span><span>R$ 1.420,00</span></div>
                <div class="flex justify-between text-muted-foreground"><span>· Dinheiro</span><span>R$ 670,00</span></div>
                <div class="flex justify-between text-muted-foreground"><span>· Pix</span><span>R$ 450,00</span></div>
                <div class="flex justify-between text-muted-foreground"><span>· Cartões</span><span>R$ 300,00</span></div>
                <div class="flex justify-between"><span>Sangria (cofre)</span><span class="text-destructive">−R$ 200,00</span></div>
                <div class="my-2 border-t border-dashed border-input"></div>
                <p class="font-sans text-sm text-muted-foreground">Pagamento misto, troco calculado, estoque baixando e aviso de mínimo.</p>
            </article>

            <article aria-label="Fechamento" class="tape relative bg-card px-6 pt-6 pb-8 font-mono text-[13px] leading-6 shadow-soft md:mt-20">
                <div class="text-xs font-bold text-primary-text">18:45 · FECHAMENTO</div>
                <div class="my-2 border-t border-dashed border-input"></div>
                <div class="flex justify-between"><span>Esperado (dinheiro)</span><span>R$ 670,00</span></div>
                <div class="flex justify-between"><span>Contado</span><span>R$ 666,00</span></div>
                <div class="flex items-baseline justify-between text-base font-bold"><span>DIFERENÇA</span><span class="text-destructive">−R$ 4,00</span></div>
                <p class="mt-1 text-xs italic text-muted-foreground">“Faltaram R$ 4,00 em moedas no troco da manhã.”</p>
                <div class="my-2 border-t border-dashed border-input"></div>
                <p class="font-sans text-sm text-muted-foreground">A justificativa é obrigatória quando não bate. O turno fecha e fica no histórico.</p>
            </article>
        </div>
        <p class="mt-8 text-xs text-muted-foreground">Valores de um turno de exemplo. Comprovante interno, não é documento fiscal.</p>
    </section>

    {{-- A tela real, sem moldura de aparelho --}}
    @if(file_exists(public_path('landing/pdv-desktop.webp')))
    <section class="border-y border-border bg-secondary py-16">
        <div class="mx-auto grid max-w-6xl items-center gap-10 px-4 lg:grid-cols-[320px_1fr]">
            <div>
                <h2 class="text-2xl font-bold tracking-tight">O balcão, do jeito que ele é.</h2>
                <p class="mt-3 text-sm leading-relaxed text-muted-foreground">Busca por nome ou código de barras, mais vendidos no topo, estoque baixo sinalizado, atalhos F2, F4 e F6. A comanda à direita mostra o total grande e um único botão: cobrar.</p>
                <p class="mt-3 text-xs text-muted-foreground">Captura real do sistema com dados de exemplo.</p>
            </div>
            <img src="/landing/pdv-desktop.webp" alt="Captura real da tela de venda rápida do Point Of Sale, com catálogo à esquerda e comanda à direita" width="1440" height="900" loading="lazy" class="w-full rounded-[12px] border border-border shadow-float">
        </div>
    </section>
    @endif

    {{-- Plugável: API, webhooks e drivers --}}
    <section id="plugavel" class="mx-auto max-w-6xl px-4 py-20">
        <div class="grid gap-10 lg:grid-cols-[1fr_1fr]">
            <div>
                <h2 class="text-3xl font-bold tracking-tight sm:text-4xl">Funciona sozinho. Conecta em tudo.</h2>
                <p class="mt-3 text-base leading-relaxed text-muted-foreground">
                    Tudo o que o balcão faz também é API. Tokens por escopo, idempotência por cabeçalho e webhooks assinados com HMAC-SHA256, com tentativas e registro de entregas.
                </p>
                <dl class="mt-8 divide-y divide-border border-y border-border text-sm">
                    <div class="grid grid-cols-[130px_1fr] gap-4 py-3"><dt class="font-semibold">Impressora</dt><dd class="text-muted-foreground">Térmica ESC/POS 58 ou 80 mm, abertura de gaveta, ou impressão do sistema.</dd></div>
                    <div class="grid grid-cols-[130px_1fr] gap-4 py-3"><dt class="font-semibold">Leitor</dt><dd class="text-muted-foreground">Leitor USB (teclado) ou câmera do celular.</dd></div>
                    <div class="grid grid-cols-[130px_1fr] gap-4 py-3"><dt class="font-semibold">Pix</dt><dd class="text-muted-foreground">QR e Copia e Cola (BR Code estático). Você confirma o recebimento no app do seu banco.</dd></div>
                    <div class="grid grid-cols-[130px_1fr] gap-4 py-3"><dt class="font-semibold">Eventos</dt><dd class="text-muted-foreground">Venda criada, caixa fechado, estoque baixo, via webhook.</dd></div>
                    <div class="grid grid-cols-[130px_1fr] gap-4 py-3"><dt class="font-semibold">ERP e fiscal</dt><dd class="text-muted-foreground">Pontos de extensão documentados. A integração em si não vem pronta.</dd></div>
                </dl>
                <div class="mt-6 flex flex-wrap gap-3">
                    <a href="{{ route('api.docs') }}" class="inline-flex h-11 items-center rounded-[8px] bg-foreground px-5 text-sm font-semibold text-background hover:opacity-90">Documentação da API v1</a>
                    <a href="{{ route('api.v1.openapi') }}" class="inline-flex h-11 items-center rounded-[8px] border border-input px-4 text-sm font-semibold hover:bg-muted">openapi.json</a>
                </div>
            </div>

            <div class="self-start overflow-hidden rounded-[12px] bg-rail text-rail-foreground shadow-float">
                <div class="flex items-center justify-between border-b border-rail-border px-4 py-2.5 font-mono text-xs text-rail-muted">
                    <span>POST /api/v1/sales</span><span>application/json</span>
                </div>
                <pre class="overflow-x-auto p-5 font-mono text-[12.5px] leading-6"><span class="text-rail-muted">Authorization: Bearer pos_live_…
Idempotency-Key: 9b4e2f10-3a2c-4f11</span>

{
  "items": [{ "product_id": 1, "qty": 2 }],
  "payments": [
    { "method": "pix",  "amount_cents": 1000 },
    { "method": "cash", "amount_cents": 300 }
  ]
}</pre>
                <div class="border-t border-rail-border px-4 py-2.5 font-mono text-xs text-rail-muted">Webhook · X-POS-Signature: sha256=…</div>
                <pre class="overflow-x-auto px-5 pb-5 font-mono text-[12.5px] leading-6">{
  "event": "sale.created",
  "data": { "code": "000123", "total_cents": 1300 }
}</pre>
            </div>
        </div>
    </section>

    {{-- O que não faz + dúvidas diretas --}}
    <section id="limites" class="border-t border-border bg-card py-16">
        <div class="mx-auto grid max-w-6xl gap-10 px-4 md:grid-cols-3">
            <div>
                <h2 class="text-base font-bold">O recibo é nota fiscal?</h2>
                <p class="mt-2 text-sm leading-relaxed text-muted-foreground">Não. É um comprovante interno de venda (58 ou 80 mm, PDF A4 e link de WhatsApp). A emissão de NFC-e ou SAT fica fora desta versão e exige certificado e credenciamento. O ponto de extensão está documentado.</p>
            </div>
            <div>
                <h2 class="text-base font-bold">E se a internet cair?</h2>
                <p class="mt-2 text-sm leading-relaxed text-muted-foreground">As vendas ficam numa fila no aparelho e sincronizam sem duplicar quando a conexão volta. Instala como PWA no celular, tablet ou computador.</p>
            </div>
            <div>
                <h2 class="text-base font-bold">Posso levar meus dados?</h2>
                <p class="mt-2 text-sm leading-relaxed text-muted-foreground">Sempre. Importa produtos por CSV, exporta vendas e estoque em CSV ou PDF, baixa tudo em JSON, faz backup do banco e apaga a conta quando quiser.</p>
            </div>
        </div>
    </section>

    {{-- Fechamento da página --}}
    <section class="bg-primary text-primary-foreground">
        <div class="mx-auto flex max-w-6xl flex-col items-start justify-between gap-6 px-4 py-14 sm:flex-row sm:items-center">
            <div>
                <h2 class="text-3xl font-bold tracking-tight">Abra o caixa hoje. Venda hoje.</h2>
                <p class="mt-2 text-sm">Crie a conta do dono, cadastre os produtos e passe a primeira venda no mesmo dia.</p>
            </div>
            <a href="{{ route('register') }}" class="inline-flex h-12 shrink-0 items-center rounded-[8px] bg-white px-6 text-sm font-semibold text-[#9F2E12] hover:bg-[#F7F4EE]">Criar minha loja</a>
        </div>
    </section>

    <footer class="bg-rail py-7 text-rail-muted">
        <div class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-3 px-4 text-xs sm:flex-row">
            <div><strong class="text-rail-foreground">Point Of Sale (P.O.S.)</strong> · As telas mostradas são capturas reais do sistema com dados de exemplo.</div>
            <div class="flex items-center gap-4">
                <a href="{{ route('api.docs') }}" class="hover:text-rail-foreground">API v1</a>
                <span>por <a href="https://edsondev.com.br" target="_blank" rel="noopener" class="font-semibold text-rail-foreground underline">edsondev.com.br</a></span>
            </div>
        </div>
    </footer>
</div>
@endsection
