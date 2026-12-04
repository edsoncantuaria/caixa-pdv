# Arquitetura: Point Of Sale (P.O.S.)

## Visão geral em camadas

O projeto separa **domínio puro** (`app/Domain/`), **adaptadores plugáveis** (`app/Drivers/`) e **bordas HTTP** (`app/Http/Controllers/`). Nenhuma regra de caixa, cálculo de troco, baixa de estoque ou assinatura de webhook depende de request HTTP.

```mermaid
flowchart LR
    UI["Balcão Web / PWA\n(Blade + Alpine.js + IndexedDB)"] --> Web["Controllers Web\n(Auth, POS, Caixa, Estoque, Relatórios)"]
    Ext["ERP / Loja / Automação\n(Bling, n8n, scripts)"] --> Api["API REST /api/v1\n(Bearer Token + Scopes)"]
    Web --> Domain["Domínio\nCashRegisterService · SaleService · StockService"]
    Api --> Domain
    Domain --> DB[("SQLite WAL\n(ou MySQL / Postgres)")]
    Domain --> Events["Eventos de Domínio\nSaleCreated · SaleCancelled\nCashRegisterClosed · LowStockDetected"]
    Events --> Webhooks["WebhookDispatcher\n(HMAC-SHA256 + Retry + Log)"]
    Events --> Mail["E-mail de Fechamento\n(Queue)"]
    Domain --> Drivers["Drivers Plugáveis\nPrinter · Payment · Notification · Fiscal · ERP"]
```

## Módulos principais

| Pasta | Responsabilidade |
|---|---|
| `app/Domain/Cash/` | Abertura/fechamento imutável de caixa, sangria/suprimento com teto por papel, relatório X e conferência Z |
| `app/Domain/Sales/` | Criação de venda atômica com idempotência (`client_uuid`), pagamento misto, troco só em dinheiro, cancelamento com estorno |
| `app/Domain/Stock/` | Entrada, saída, ajuste, inventário, baixa com trava (`lockForUpdate`) e disparo de `LowStockDetected` |
| `app/Domain/Support/` | `Money` (centavos inteiros), `PixBrCode` (EMV QRCPS-MPM + CRC16 + SVG), `Totp` (RFC 6238) |
| `app/Domain/Webhooks/` | Enfileiramento idempotente, assinatura HMAC-SHA256 (`X-POS-Signature`), retentativa exponencial e log |
| `app/Drivers/` | Contratos estáveis + drivers reais (`EscPosDriver`, `PixStaticPaymentDriver`, `WhatsAppLinkDriver`, `NullFiscalEmitter`, `NullErpConnector`) e fakes para teste |
| `app/Http/Controllers/Api/V1/` | API REST versionada, OpenAPI 3.1 e idempotência por cabeçalho `Idempotency-Key` |

## Concorrência e integridade
- **Dinheiro:** sempre `integer`/`bigInteger` em centavos (zero float).
- **Transações e travas:** `DB::transaction()` + `lockForUpdate()` na loja (numeração sequencial de recibo e unicidade de caixa aberto), no turno ativo e nos produtos durante baixa/estorno de estoque.
- **SQLite WAL:** habilitado no boot (`PRAGMA journal_mode = WAL; PRAGMA foreign_keys = ON; PRAGMA busy_timeout = 5000;`), com suporte transparente a MySQL/PostgreSQL via `.env`.
- **Idempotência:** vendas aceitam `client_uuid` (ou `Idempotency-Key` na API) com índice único `(store_id, client_uuid)`. Entregas de webhook têm índice único `(webhook_id, event_id)`.
