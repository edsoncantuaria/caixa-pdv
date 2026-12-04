# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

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
