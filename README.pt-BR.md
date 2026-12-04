<div align="center">
  <img src="./design/logo/logo-light.svg" alt="Logo do Point Of Sale (P.O.S.)" width="180">
  <h1>Point Of Sale (P.O.S.)</h1>
  <p><b>Caixa aberto, venda rápida e fechamento sem susto — simples no balcão e plugável em tudo.</b></p>
  <p>
    <a href="./README.md">English</a> ·
    <a href="#comecar-em-1-minuto">Começar</a> ·
    <a href="#como-testar">Testes</a> ·
    <a href="./docs/arquitetura.md">Arquitetura</a> ·
    <a href="./docs/runbook.md">Runbook</a> ·
    <a href="https://edsondev.com.br">edsondev.com.br</a>
  </p>
</div>

<div align="center">
  <img src="./docs/screenshots/hero.png" alt="Página inicial do Point Of Sale exibindo capturas reais da tela de Venda rápida no computador e no celular" width="760">
</div>

## O que é

Sistema completo de ponto de venda e controle de caixa em **Laravel 13**, feito para loja pequena, MEI, quiosque, feira, barbearia, lanchonete e ateliê. Roda sozinho (self-hosted leve com SQLite WAL) ou integrado a ERPs e lojas virtuais pela API `/api/v1` e webhooks assinados.

- **Caixa do dia:** abertura com fundo de troco, sangria e suprimento com motivo e teto por papel, relatório parcial (X), fechamento imutável (Z) com conferência esperado × contado por forma de pagamento, modo cego opcional e justificativa obrigatória para diferença.
- **Venda rápida:** busca instantânea, leitor de código de barras (USB HID e câmera `BarcodeDetector`), desconto em R$ ou %, pagamento misto com saldo vivo, atalhos de cédulas para troco, operação 100% por teclado (`F2`, `F4`, `F6`, `Esc`) e fila offline (PWA) com sincronização idempotente.
- **Estoque simples:** produtos, variações opcionais, baixa atômica com trava na venda, estorno automático no cancelamento, entrada/saída/inventário, alerta de estoque mínimo e importação/exportação CSV.
- **Recibo simples:** térmico 58/80 mm, PDF A4, reimpressão auditada, página pública sem login para o cliente, botão de envio no WhatsApp e Pix BR Code estático (EMV + CRC16 + QR SVG).
- **Relatórios e dados livres:** faturamento, formas de pagamento, mais vendidos, ticket médio, diferenças de caixa, estoque baixo, acompanhamento opcional do limite anual MEI, exportação CSV/PDF/JSON, backup SQLite (`VACUUM INTO`) e exclusão permanente da conta.
- **Plugável em tudo:** API REST `/api/v1`, OpenAPI 3.1 (`/api/docs`), tokens por escopo, webhooks assinados (HMAC-SHA256) com idempotência e log de reenvio, além de drivers desacoplados para impressora ESC/POS + gaveta, pagamento, notificação, fiscal e ERP.

## O que não é

- **Não emite nota fiscal (NFC-e / SAT / NF-e):** todo recibo avisa *"Comprovante interno de venda — não é documento fiscal"*. Entrega apenas o ponto de extensão `FiscalEmitter` e documentação em [docs/referencias.md](./docs/referencias.md).
- **Não confirma pagamento Pix automaticamente:** gera o BR Code estático do Banco Central; a confirmação exige conferência no app do banco ou um driver de PSP.
- **Não foi validado em impressora térmica ou gaveta física:** o driver `EscPosDriver` gera os bytes reais ESC/POS (incluindo corte e pulso `1B 70` de gaveta) e é testado unitariamente, mas a saída física precisa ser testada no equipamento alvo.

## Começar em 1 minuto

Requisitos: PHP 8.3+ (`pdo_sqlite`, `mbstring`, `dom`), Composer 2 e Node 20+.

```sh
composer install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite && php artisan migrate
php artisan db:seed --class=DemoStoreSeeder   # opcional: loja fictícia de exemplo
npm install && npm run tokens && npm run build
php artisan serve
```

Acesse `http://localhost:8000`. Crie sua própria conta em `/criar-conta` ou entre com a loja de exemplo (`dono@exemplo.test` / `SenhaForte123!`, PINs `1234`, `2345`, `3456`).

## Prints reais

<img src="./docs/screenshots/pdv-1440.png" alt="Tela de Venda rápida no desktop com grade de produtos à esquerda e sacola com pagamento misto à direita" width="760">

<img src="./docs/screenshots/pdv-390.png" alt="Tela de Venda rápida no celular em 390 px com barra inferior flutuante" width="320">

## Como testar

```sh
vendor/bin/pint --test
vendor/bin/phpstan analyse --memory-limit=512M
npm run check
php artisan test
npx playwright test
```

## Orçamento de assets e glossário de copy

- **Orçamento JS/CSS (build de produção):** `app.js` ~22,3 kB gzip (Alpine.js + terminal PDV + fila offline); `app.css` ~8,7 kB gzip; fonte `Plus Jakarta Sans` servida localmente.
- **Glossário PT-BR (checado no CI via `npm run copy:check`):**

| Não usar no balcão | Usar |
|---|---|
| Dashboard | Caixa do dia / Relatórios |
| Tenant / Workspace | Loja |
| Slug | Identificador |
| Checkout | Finalizar venda |

## Documentação

- [Produto (pessoa-alvo e jornada)](./docs/produto.md)
- [Pesquisa de mercado, integrações e legislação](./docs/referencias.md)
- [Identidade, tokens e logo](./docs/identidade.md)
- [Arquitetura e camadas](./docs/arquitetura.md)
- [Decisões (ADRs)](./docs/decisoes.md)
- [Runbook de operação e deploy](./docs/runbook.md)
- [Relatório de verificação e medidas](./docs/relatorio.md)
- [Revisão honesta (código e UX)](./docs/revisao.md)

## Licença

MIT — ver [LICENSE](./LICENSE).
