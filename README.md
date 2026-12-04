<div align="center">
  <img src="./design/logo/logo-light.svg" alt="Point Of Sale (P.O.S.) logo" width="180">
  <h1>Point Of Sale (P.O.S.)</h1>
  <p><b>Cash register, fast counter sales, simple inventory, receipts and pluggable REST/Webhook API in Laravel 13.</b></p>
  <p>
    <a href="./README.pt-BR.md"><b>Português (detalhado)</b></a> ·
    <a href="#quickstart">Quickstart</a> ·
    <a href="#how-to-test">Tests</a> ·
    <a href="./docs/arquitetura.md">Architecture</a> ·
    <a href="https://edsondev.com.br">edsondev.com.br</a>
  </p>
</div>

<div align="center">
  <img src="./docs/screenshots/hero.png" alt="Point Of Sale landing page showing real desktop and mobile screenshots of the fast checkout screen" width="760">
</div>

## What it is

A production-ready, 100% Brazilian Portuguese (pt-BR) Point of Sale built with **Laravel 13**, **PHP 8.3+**, **Blade + Alpine.js + Vite** and **SQLite (WAL)** (with MySQL/PostgreSQL support via `.env`). Designed for small shops, MEIs, kiosks, barbershops and studios to run standalone or embedded via its `/api/v1` REST API and HMAC-signed webhooks.

For full documentation, domain rules, glossary and screenshots in Portuguese, read [README.pt-BR.md](./README.pt-BR.md).

## What it is not

- Not a fiscal issuer (NFC-e / SAT / NF-e): receipts clearly state *"Comprovante interno de venda — não é documento fiscal"*. Only the `FiscalEmitter` extension interface is provided.
- Not an automatic Pix payment confirmer: generates standard Brazilian Central Bank static BR Codes (EMV + CRC16); automatic settlement requires a PSP API driver.
- Not tied to paid payment terminals or ERPs: exposes `/api/v1`, OpenAPI 3.1, signed webhooks and `ErpConnector` / `PaymentDriver` interfaces.

## NF-e import (stock in)

The Stock screen can read a supplier NF-e/NFC-e XML (model 55/65, with or without `nfeProc`) to add purchased items into inventory. The flow is read-only and local: upload or paste the XML, review a readable preview (issuer, recipient, access key, totals, validation report), match each item to an existing product (by barcode, then SKU, then normalized name) or create a new one, then confirm the stock-in with the system modal.

Honest limits:
- Read-only: it does not issue fiscal documents, does not validate the digital signature, and does not query SEFAZ.
- Stock is tracked as whole units; fractional quantities in the note are flagged and must be rounded on import.
- The same access key cannot be imported twice for the same store.
- XML is parsed with external entities/DOCTYPE disabled and a 1 MB limit. Synthetic fixtures live in `database/fixtures/nfe/`.

## Quickstart

Requires PHP 8.3+ (`pdo_sqlite`, `mbstring`, `dom`), Composer 2 and Node 20+.

```sh
composer install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite && php artisan migrate
php artisan db:seed --class=DemoStoreSeeder   # optional fictional store
npm install && npm run tokens && npm run build
php artisan serve
```

Open `http://localhost:8000`. Optional example login: `dono@exemplo.test` / `SenhaForte123!` (PINs `1234`, `2345`, `3456`).

## How to test

```sh
vendor/bin/pint --test
vendor/bin/phpstan analyse --memory-limit=512M
npm run check
php artisan test
npx playwright test
```

## Project structure

- `app/Domain/` — HTTP-independent cash register, sales, stock, Pix BR Code, TOTP and webhook services
- `app/Drivers/` — Pluggable contracts & drivers (ESC/POS thermal printer + cash drawer kick, Pix static, WhatsApp link, fiscal & ERP extension points, fakes)
- `app/Http/Controllers/Api/V1/` — Versioned REST API (`/api/v1`) and OpenAPI 3.1 (`docs/openapi.json`)
- `design/` — Single source of truth `tokens.json` and B6 SVG/PWA/OG brand assets
- `deploy/` — Hardened Docker Compose (`<= 192 MB`, `read_only`, `cap_drop: ALL`) and Cloudflare Tunnel example

## License

MIT — see [LICENSE](./LICENSE).
