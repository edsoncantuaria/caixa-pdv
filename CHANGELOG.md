# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added
- Credit card installments (1x-12x), down payment with balance, full store credit and a receivables screen (`/a-receber`) with per-installment settlement and receipts. Cash close and reports count only money actually received.
- Write-off of the remaining balance for partial sales that can no longer be cancelled (settled installment or closed cash shift; reason required, audited, shown in reports and history).
- Stock-in by NF-e/NFC-e XML: upload or paste the supplier note, review a readable preview (issuer, recipient, access key, totals, validation), match items by barcode/SKU/name or create products, and apply the stock-in with an audit record and per-store access-key idempotency. Read-only (no signature validation, no SEFAZ query); stock remains whole units.
- Store CPF/CNPJ is now validated (check digits) in onboarding and settings, and a "Buscar CNPJ" button fills the store name and city from the public Receita Federal data (BrasilAPI, 24 h cache; manual entry keeps working if the service is down). The endpoint is `GET /consulta/cnpj/{cnpj}` (authenticated, 20 requests/min); `POS_CNPJ_API_URL` overrides the provider.

### Changed
- Playwright now runs against an isolated `database/e2e.sqlite`, so `migrate:fresh` never touches the development database.
- Sales with a balance get the status `partial`; reports separate sold, received and receivable amounts.

## [0.2.1] - 2026-12-04

### Changed
- Mobile POS terminal: status line on a single row, icon-only scanner and drawer buttons, compact product cards with low-stock hint beside the price, cart bar with correct plural ("1 item", "2 itens").
- Mobile bottom navigation now shows an icon above each label.
- Daily revenue chart shows the value above each bar and the date under it for ranges up to 14 days, with bars no longer lopsided in short periods.

### Fixed
- Horizontal page scroll on mobile in Stock (table columns crushed, "Low" badge clipped) and Cash close (grid track grew with the table). Stock rows now drop the level bar and minimum on narrow screens.
- Accessible name of the scanner button now starts with its visible label.

### Added
- E2E check that no authenticated screen scrolls horizontally at 390 px.

## [0.2.0] - 2026-12-04

### Changed
- New visual identity "Papel Térmico e Tinta": terracotta, ink and paper palette, IBM Plex Sans and Mono, dark rail navigation, new logo and favicon set.
- POS terminal rebuilt around a receipt-style cart, top sellers and a mobile-first horizontal category bar.
- Cash close screen with live per-method differences, bill and coin counter, and a live receipt tape.
- Landing page with its own composition (live receipt demo, day-in-a-tape sections, real screenshot, API block).
- Login, sign-up and password recovery screens redesigned; demo credentials are no longer shown in the UI.
- Tender modal, Settings, Integrations and Sales screens aligned to the new identity.
- Audit log in Settings shows readable action names and amounts instead of raw JSON.

### Added
- System confirmation modal (`alertdialog`, focus trap, Esc) for every destructive or irreversible action: close cash register, cancel sale, deactivate operator, turn off 2FA, delete account, revoke token, delete webhook, clear cart. Native `alert`/`confirm` are never used and an e2e test guards it.
- Stock screen as a table with level bars and side drawers (adjust, new product, CSV import).
- Reports with daily revenue chart, period shortcuts and MEI limit progress bar.
- Working password reset: emailed single-use link, rate limiting, audit entry and tests.

### Fixed
- Primary button contrast and focus states flagged by axe.

## [0.1.0] - 2026-12-04

### Added
- Cash register lifecycle: opening float, withdrawals (sangria), supplies (suprimento), X partial summary, Z immutable close with expected vs. counted reconciliation, blind-close option and mandatory difference justification.
- Fast POS terminal (desktop, tablet and mobile): instant search, USB HID & camera (`BarcodeDetector`) barcode scanning, mixed payments, quick cash denomination pills, keyboard shortcuts (`F2`, `F4`, `F6`, `Esc`), and PWA offline queue with idempotent sync.
- Simple inventory management with optional variants, atomic stock deduction on sales, automatic return on cancellation, minimum-stock alerts, manual adjustments/inventory and CSV import/export.
- Multichannel non-fiscal receipts: thermal 58/80 mm, A4 PDF, audited reprints, public client link without login, WhatsApp share link and native static Pix BR Code (EMV QRCPS-MPM + CRC16 + SVG QR).
- Period reports (revenue, payment methods, top products, average ticket, cash differences, low stock, optional MEI annual limit tracker) with CSV and PDF export.
- Multi-user roles (`owner`, `manager`, `cashier`) enforced on the backend, quick operator switch by PIN, optional TOTP 2FA, append-only audit logs, full JSON export, consistent SQLite `VACUUM INTO` backup and permanent account deletion.
- Pluggable integration engine: versioned REST API `/api/v1` with OpenAPI 3.1 spec, scoped personal tokens, HMAC-SHA256 signed webhooks with idempotency, retries and delivery logs, plus decoupled driver interfaces (`PrinterDriver`, `PaymentDriver`, `NotificationDriver`, `FiscalEmitter`, `ErpConnector`).
- Design system (`design/tokens.json`) with light and AMOLED dark modes, Plus Jakarta Sans typography, B6 brand assets and product landing page with real screenshots.
