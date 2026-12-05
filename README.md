<a id="readme-top"></a>

<div align="center">
  <img src="./design/logo/logo-light.svg" alt="Point Of Sale (P.O.S.) logo" width="160">
  <h1>Point Of Sale (P.O.S.)</h1>
  <p><strong>Cash register, fast counter sales, simple inventory and internal receipts — a self-hosted POS in Laravel.</strong></p>
  <p>Built for small Brazilian shops (MEI, kiosks, barbershops). Runs standalone or behind an API. Not a fiscal issuer.</p>
  <p>
    <a href="#quickstart">Quickstart</a> ·
    <a href="#how-to-test">Tests</a> ·
    <a href="./README.pt-BR.md">Documentação completa (pt-BR)</a> ·
    <a href="https://edsondev.com.br">edsondev.com.br</a>
  </p>
  <p>
    <strong>English</strong> · <a href="./README.pt-BR.md">Português (Brasil)</a>
  </p>
  <p>
    <a href="./.github/workflows/ci.yml"><img alt="CI" src="https://img.shields.io/badge/CI-GitHub_Actions-2d6a4f"></a>
    <img alt="License MIT" src="https://img.shields.io/badge/license-MIT-444">
    <img alt="Laravel 13" src="https://img.shields.io/badge/Laravel-13-444">
  </p>
</div>

> [!IMPORTANT]
> Internal sale receipt only — **not a fiscal/tax document** (no NFC-e/SAT/NF-e). Pix is a static BR Code (no automatic confirmation). Demo data is fictional.

<div align="center">
  <img src="./docs/assets/preview.gif" alt="Real P.O.S. flow: login, fast sale, mixed payment and receipt" width="760">
</div>

## What it is

A self-hosted Point of Sale built with **Laravel 13**, PHP 8.3+, Blade + Alpine.js and SQLite (WAL) (MySQL/PostgreSQL via `.env`). It covers day-to-day counter operation: cash register open/close with difference tracking, fast checkout (barcode, discount, mixed payment, change), simple inventory, thermal/A4/public receipt, and a pluggable REST API (`/api/v1`) with HMAC-signed webhooks.

## What it is not

- Not a fiscal issuer (NFC-e/SAT/NF-e). NF-e XML import is read-only stock-in (no SEFAZ query, no signature validation).
- Not an automatic Pix confirmer (static EMV BR Code; PSP driver needed for auto-confirmation).
- Not an ERP/accounting suite.

## Quickstart

Requires PHP 8.3+ (`pdo_sqlite`, `mbstring`, `dom`, `xml`), Composer 2, Node 20+.

```sh
composer setup
php artisan db:seed --class=DemoStoreSeeder   # optional fictional demo store
php artisan serve
```

Open `http://localhost:8000`. Expected health check:

```sh
curl -s http://localhost:8000/health
# {"status":"ok","db":"ok","version":"0.2.0"}
```

Demo credential (local/seed only, never shown in the UI): `dono@exemplo.test` / `SenhaForte123!`.

## How to test

```sh
composer check          # Pint + PHPStan (Larastan lvl 5) + PHPUnit (SQLite :memory:)
npm run test:e2e        # Playwright (port 18011, isolated database/e2e.sqlite)
```

Measured result: `55 tests, 311 assertions` passing (`composer check`).

## Documentation

Full Portuguese documentation (features, validations table, screenshots, runbook): [README.pt-BR.md](./README.pt-BR.md).

## License

MIT — see [LICENSE](./LICENSE). Built by [Edson Cantuaria](https://edsondev.com.br).
