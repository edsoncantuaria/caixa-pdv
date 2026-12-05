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

## ADRs do produto

Os ADRs de produto/arquitetura permanecem em [decisoes.md](./decisoes.md) (conteúdo histórico detalhado).
