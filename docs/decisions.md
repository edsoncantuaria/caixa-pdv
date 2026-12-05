# Decisões

## Referência (clean code / estrutura)

Fonte de anatomia: `laravel/laravel` (skeleton oficial, estrutura/arquivos-chave baixados em `/home/edson/Storage/Projetos/_padrao/ref/laravel__laravel/`). Higiene de repo (CONTRIBUTING/SECURITY/CI/README): referência `thor` (`/home/edson/Storage/Projetos/thor`). Nenhum texto/marca/visual copiado.

| Referência (repo) | O que espelhei | Onde no nosso código | Divergência e por quê |
|---|---|---|---|
| laravel/laravel `composer.json` scripts (`setup`, `dev`, `test`) | Scripts `setup` (install, .env, key:generate, migrate, npm install/build), `dev` e `test` (`config:clear` + `artisan test`) | `composer.json` (`scripts.setup/dev/test`) | Mantive `dev` simples (o skeleton usa `Composer::Config::disableProcessTimeout` + `artisan dev`); adicionamos `check` próprio. |
| laravel/laravel `composer.json` (check de qualidade) | Gate de qualidade em script único | `composer.json` (`scripts.check` = `pint --test` + `phpstan analyse` + `artisan test`) | O skeleton não traz `check`; adicionamos para espelhar a disciplina de um comando único de verificação. |
| laravel/laravel `require-dev` (Pint, PHPUnit, sem estilo próprio) | `laravel/pint` em require-dev; sem preset de estilo customizado | `composer.json` (`require-dev.laravel/pint`), ausência de `pint.json` | Também usamos `larastan/larastan` (não há no skeleton) para análise estática de nível 5. |
| laravel/laravel `phpunit.xml` | Suítes `Unit` e `Feature`, `APP_ENV=testing`, SQLite em memória, `CACHE_STORE=array`, `MAIL_MAILER=array`, `QUEUE_CONNECTION=sync`, `SESSION_DRIVER=array` | `phpunit.xml` | Mantivemos as mesmas chaves; adicionamos `NIGHTWATCH_ENABLED=false`/`PULSE_ENABLED=false`/`TELESCOPE_ENABLED=false` (já presentes no projeto). |
| laravel/laravel estrutura `tests/Feature` + `tests/Unit` + `tests/TestCase.php` | Separação Unit/Feature e `TestCase` base | `tests/Feature/*`, `tests/Unit/*`, `tests/TestCase.php` | Testes específicos do domínio (caixa, NF-e, webhook) em vez dos exemplos genéricos do skeleton. |
| laravel/laravel `.editorconfig` | Regras de charset/lf/indent/trim; exceções para `*.md` e `*.{yml,yaml}` | `.editorconfig` | Adicionada regra para `[{compose,docker-compose}.{yml,yaml}]` (indent 4) por causa do deploy Docker. |
| laravel/laravel `.env.example` | `.env.example` versionado com chaves de app/db/sessão/mail/queue/cache | `.env.example` | Valores padrão voltados ao produto local (pt-BR, `APP_NAME="Point Of Sale"`, timezone `America/Sao_Paulo`, mail `log`); segredos reais nunca commitados. |
| laravel/laravel convenção de camadas (controller fino, domínio separado) | Controllers HTTP orquestram; regra de negócio em `app/Domain/*` e integrações em `app/Services/*`; validação/autorização na borda HTTP | `app/Domain/Cash|Sales|Stock|Nfe|Support|Webhooks`, `app/Services/CnpjLookup.php`, `app/Http/Controllers/*` | O skeleton é mínimo; aqui o domínio é explícito. Autorização usa Gates centralizados em `AppServiceProvider` (adequado ao tamanho atual) em vez de Policies por recurso — registrado como evolução futura. |
| thor (higiene) `CONTRIBUTING/SECURITY/CODE_OF_CONDUCT/CI/templates` | CONTRIBUTING com clone→PR e comandos reais, SECURITY com reporte privado, CODE_OF_CONDUCT, CI no mesmo gate, templates de issue/PR | `CONTRIBUTING.md`, `SECURITY.md`, `CODE_OF_CONDUCT.md`, `.github/workflows/ci.yml`, `.github/ISSUE_TEMPLATE/*`, `.github/PULL_REQUEST_TEMPLATE.md` | Linguagem/stack adaptadas (PHP/Laravel) e contato de segurança do mantenedor; CI inclui Playwright e2e além do gate PHP. |

## Código limpo

Regra adotada a partir de 2026-12-05: nenhum arquivo de produção acima de 300 linhas, funções pequenas, uma responsabilidade por arquivo, nomes que dizem a intenção, sem duplicação e sem código morto. Nesta rodada não foi necessária nenhuma exceção documentada; catálogos de i18n e arquivos gerados continuam fora da contagem do medidor.

| Arquivo | Linhas antes | Linhas depois | O que foi extraído |
|---|---:|---:|---|
| `resources/js/app.js` | 604 | 28 | `lib/money.js` (dinheiro e totais puros), `lib/documents.js` (CPF/CNPJ), `lib/theme.js`, `lib/confirm.js`, `lib/reveal.js`, `lib/service-worker.js`; `pos/terminal.js` (estado e getters), `pos/cart.js`, `pos/catalog.js`, `pos/payments.js`, `pos/checkout.js`, `pos/offline.js`, `pos/camera.js`, `pos/shortcuts.js`; `components/landing-tape.js`, `components/document-field.js`. |
| `resources/views/pos/index.blade.php` | 351 | 35 | `pos/partials/status-header`, `search-box`, `last-sale-banner`, `top-sellers`, `category-filter`, `product-grid`, `cart-sidebar`, `mobile-cart`, `tender-modal`, `pix-modal`, `camera-modal`. |
| `resources/views/landing/index.blade.php` | 338 | 49 | `landing/partials/rail`, `mobile-header`, `hero`, `cobra`, `emite`, `fecha`, `estoque`, `conecta`, `limites`, `planos`, `cta`, `footer`. |
| `resources/views/cash/index.blade.php` | 331 | 28 | `cash/partials/header`, `open-form`, `summary`, `close-form`, `count-table`, `bills-counter`, `difference-reason`, `movement-section`, `closing-tape`, `history`; cálculos do formulário em `resources/js/cash/close-form.js` (`cashCloseForm`). |
| `app/Domain/Sales/SaleService.php` | 322 | 252 | `SaleDraft`, `ResolvedSaleItems`, `SaleItemResolver`, `SalePaymentValidator`, `SalePaymentSummary`, `SaleCancellationService`. |

Funções grandes também foram quebradas: `finalizeSale` virou `finalizeSale` + `finishOfflineSale` + `submitSale`; `init` do PDV virou `loadQueue`, `registerConnectivityListeners`, `registerTerminalShortcuts` e `cacheCatalog`; o fechamento de caixa saiu do `x-data` inline da Blade para um componente com funções pequenas.

Funções puras de dinheiro, documentos e catálogo não dependem de DOM e têm testes com Vitest (`npm run test:unit`, 25 testes). O `check` passou a rodar esses testes antes do build.

### Medidor antes

```text
| projeto | arq. prod | >300 | >500 | maior arquivo | escapes de tipo | depuração | TODO |
|---|---|---|---|---|---|---|---|
| caixa-pdv | 142 | 5 | 1 | resources/js/app.js (604) | 0 | 0 | 0 |
```

### Medidor depois

```text
| projeto | arq. prod | >300 | >500 | maior arquivo | escapes de tipo | depuração | TODO |
|---|---|---|---|---|---|---|---|
| caixa-pdv | 193 | 0 | 0 | - | 0 | 0 | 0 |
```

### Prova

Linha de base antes do refactor: `php artisan test` 55 testes e 311 asserções, `pint --test` limpo, `phpstan` 0 erros, `npm run build` concluído e Playwright com 18 passando, 3 ignorados e 1 falha pré-existente na máscara de CNPJ. Ao final: os mesmos 55 testes e 311 asserções, `pint --test` limpo, `phpstan` 0 erros, `npm run build` concluído, `npm run test:unit` com 25 testes e Playwright com 19 passando e 3 ignorados. A falha de máscara deixou de ocorrer depois da extração do componente `documentField`, sem alteração nas asserções do teste.

## ADRs do produto

Os ADRs de produto/arquitetura permanecem em [decisoes.md](./decisoes.md) (conteúdo histórico detalhado).
