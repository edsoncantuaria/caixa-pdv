# Decisões de arquitetura e produto (ADRs)

## ADR-01: Laravel 13 com Blade + Alpine.js + Vite (sem React/Inertia)
- **Decisão:** usar Blade no servidor com Alpine.js (63 kB / 22 kB gzip total) para reatividade local do PDV e fila offline.
- **Motivo:** o objetivo do projeto é demonstrar domínio sólido de Laravel moderno, manter orçamento de JS minúsculo (Lighthouse >= 95), eliminar complexidade de SSR/Node em produção e manter o container Docker bem abaixo de 192 MB.
- **Trade-off:** telas complexas dependem de organização disciplinada em partials Blade e componentes Alpine.

## ADR-02: Dinheiro em centavos inteiros
- **Decisão:** todos os campos monetários no banco, domínio, API `/api/v1` e JS trafegam em centavos inteiros (`*_cents`).
- **Motivo:** evita erros de arredondamento de ponto flutuante em fechamento de caixa e pagamento misto.

## ADR-03: SQLite em modo WAL como padrão self-hosted
- **Decisão:** SQLite WAL por padrão, com compatibilidade total com MySQL e PostgreSQL via variáveis `DB_*`.
- **Motivo:** instalação em 1 comando sem banco externo e operação confortável em VPS de 1 vCPU / 192 MB, com backup consistente via `VACUUM INTO`.

## ADR-04: Dependências adicionadas (mínimas e justificadas)
- `dompdf/dompdf`: geração de PDFs A4 (recibos e relatórios) em PHP puro, sem precisar de Chromium no servidor de produção.
- `chillerlan/php-qrcode`: geração determinística de QR Code SVG para o Pix BR Code estático.
- `larastan/larastan` (dev): análise estática PHP nível 5 no CI.
- `alpinejs` e `@fontsource/plus-jakarta-sans`: reatividade do terminal PDV e tipografia local sem requisição externa.
- `@playwright/test` e `@axe-core/playwright` (dev): testes E2E, acessibilidade WCAG e capturas reais.

## ADR-05: Composição própria da Landing Page (regra anti-esqueleto repetido)
- **Correção aplicada:** a primeira versão da landing repetia o esqueleto da landing do Brio (hero centralizado com selo + dois CTAs + moldura escura com desktop e celular + CTA escuro final). Foi refeita com composição e conceito próprios do balcão.
- **Processo no Stitch:** duas composições foram rascunhadas no projeto `projects/15262992345300738189` (`docs/rascunhos/stitch-landing-1.png` — *Balcão Vivo* — e `stitch-landing-2.png` — *Fita & Balcão Editorial*). A Composição 1 foi escolhida por colocar o terminal interativo como protagonista logo acima da dobra sem parecer um painel interno frio.
- **Estrutura final:** abertura assimétrica 42/58 com **balcão interativo real** em Alpine.js (itens de exemplo rotulados *"Exemplo interativo · nada é enviado"*, sacola viva, Dinheiro/Pix e faixa petróleo de troco calculado) → **fechamento do dia como fita térmica em escala real** ao lado dos 3 números grandes (Esperado, Contado, Diferença `R$ 0,00`) e capturas reais do sistema → bloco técnico único **Plugável em tudo** (`POST /api/v1/sales` + HMAC) → **3 dúvidas diretas em 3 colunas** + rodapé claro com link para `edsondev.com.br`.
- **Omitidas com justificativa:** hero centralizado com selo, moldura escura com dois aparelhos, marquee infinito (anti-slop), depoimentos (sem depoimento real) e CTA escuro final repetido.

## ADR-06: Emissão fiscal (NFC-e/SAT) e ERP externo fora da v0.1.0
- **Decisão:** entregar interfaces `FiscalEmitter` (`NullFiscalEmitter`) e `ErpConnector` (`NullErpConnector`) + API `/api/v1` + Webhooks HMAC, com aviso explícito *"Comprovante interno de venda — não é documento fiscal"* em todo recibo.
- **Motivo:** emissão fiscal real exige certificado A1/A3, CSC e homologação estadual SEFAZ; manter o limite explícito evita prometer o que não foi validado em produção.

## ADR-07: Venda parcial e cancelamento
- **Decisão:** o resto é uma venda com status `partial` e parcelas em `sale_installments`; cada recebimento é um `sale_payment` ligado ao turno em que entrou. Com qualquer parcela baixada, o cancelamento é bloqueado.
- **Motivo:** cancelar apagaria dinheiro já contado em um turno, possivelmente fechado. A devolução fica explícita (sangria justificada + entrada no estoque).

## ADR-08: Baixa como perda
- **Decisão:** a perda vale para todo o saldo pendente da venda, que passa a `written_off`. O valor, o autor, a data e o motivo ficam na venda e na auditoria. Não há movimento de caixa.
- **Motivo:** nada saiu nem entrou na gaveta; apagar ou cancelar a venda distorceria o histórico e o estoque.
- **Quando vale:** só quando o cancelamento já não é possível (parcela baixada ou caixa da venda fechado), para que toda venda com saldo tenha exatamente uma saída além do recebimento.
