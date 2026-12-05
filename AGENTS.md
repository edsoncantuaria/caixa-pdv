# AGENTS.md

## Comandos

```sh
composer setup          # instala deps, .env, key, migrate, npm install/build
composer dev            # servidor de desenvolvimento
composer check          # pint --test + phpstan + php artisan test
npm run build           # build dos assets (Vite)
npm run check           # tokens + copy + build + composer check + e2e
npm run test:e2e        # Playwright (porta 18011, banco database/e2e.sqlite)
npm run screenshots     # gera capturas em docs/screenshots/ e docs/assets/
```

## Estrutura

- `app/Domain/` — regras de negócio (caixa, vendas, estoque, NF-e, Pix, webhooks).
- `app/Http/Controllers/` — controllers finos; validação via Form Requests.
- `app/Models/` — Eloquent.
- `app/Services/` — integrações externas (consulta CNPJ).
- `resources/views/` — Blade; `resources/js/app.js` + Alpine.js.
- `routes/web.php` e `routes/api.php` — rotas.
- `tests/Feature` e `tests/Unit` — PHPUnit (SQLite em memória).
- `e2e/` — Playwright.

## Convenções

- Dinheiro em centavos inteiros (`*_cents`); formatação só na borda.
- Validação no servidor (Form Request) e no cliente; mensagens em pt-BR.
- Não commitar `.env`, segredos ou arquivos gerados por engano.
