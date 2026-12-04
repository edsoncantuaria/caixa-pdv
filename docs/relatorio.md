# Relatório de verificação — v0.1.0

Data: 2026-12-04. Todas as medições abaixo foram executadas nesta máquina (Linux, PHP 8.5.4, Node 24.22.3, Google Chrome local, Docker 29.9.3). O que não foi exercitado está declarado em "Limites conhecidos".

## 1. Testes e verificação automatizada

| Verificação | Resultado | Comando |
|---|---|---|
| PHPUnit (Unit + Feature: dinheiro, Pix BR Code CRC16 + SVG, TOTP, ESC/POS + gaveta, ciclo completo de caixa, pagamento misto, idempotência, estoque baixo, cancelamento, papéis, PIN, isolamento entre lojas, PDF, térmico, link público, API `/api/v1` com escopos e webhooks HMAC) | **12 testes, 83 assertions, 100% passam (567 ms)** | `php artisan test` |
| Estilo de código (Laravel Pint) | **0 violações** | `vendor/bin/pint --test` |
| Análise estática (Larastan nível 5) | **0 erros** | `vendor/bin/phpstan analyse --memory-limit=512M` |
| Tokens WCAG AA + CSS sincronizado + lint de views + copy PT-BR | **0 violações** | `npm run check` |
| Build Vite de produção | **passa** (`app.js` 22,57 kB gzip · `app.css` 8,73 kB gzip) | `npm run build` |
| Playwright E2E + acessibilidade `axe` (WCAG 2.1 A/AA) | **2 suítes passam** (landing interativa, cadastro → onboarding → venda mista → recibo → sangria → fechamento com diferença + 9 telas no `axe` com **0 violações sérias/críticas** + capturas reais 1440 e 390) | `npx playwright test` |

## 2. Lighthouse mobile (container Docker de produção, `http://127.0.0.1:18080`)

| Tela | Desempenho | Acessibilidade | Boas práticas | SEO | LCP | TBT | CLS |
|---|---:|---:|---:|---:|---:|---:|---:|
| Landing (`/`) | **97** | 93 | 96 | 83* | 1,3 s | 180 ms | 0 |
| Entrar (`/entrar`) | **100** | 93 | 96 | 83* | 1,0 s | 60 ms | 0 |
| API Docs (`/api/docs`) | **100** | 91 | 96 | 83* | 1,0 s | 80 ms | 0 |

*\*Meta description adicionada logo após a rodada para elevar o SEO.*

## 3. Memória e carga em container Docker (limites da VPS `edsondev`)

Imagem `pos-app:0.1.0` (`php:8.4-cli-alpine` multi-stage, `composer --no-dev`, assets Vite compilados) executada exatamente com os limites de `padrao-deploy-edsondev.md`:
`--memory=192m --memory-swap=192m --cpus=0.25 --pids-limit=100 --read-only --tmpfs /tmp:size=32m,mode=1777 --cap-drop=ALL --security-opt=no-new-privileges`.

- `GET /health`: `{"status":"ok","db":"ok","version":"0.1.0"}`
- Carga: **120 requisições** (12 lotes × 10 concorrentes em `/`, `/health`, `/entrar`, `/api/docs`, `/api/v1/openapi.json`) — **120 ok, 0 falhas** em 14,9 s (0,25 vCPU).
- `docker stats`: **50,03 MiB / 192 MiB (26,06%)**, **1 PID** (teto 100).
- **Pico real (`/sys/fs/cgroup/memory.peak`):** `58.638.336` bytes (**55,92 MiB** — menos de 30% do teto de 192 MiB).

## 4. Comparação lado a lado com `agendaf.com.br`

| Tela | Referência (`agendaf.com.br`) | Point Of Sale v0.1.0 (prints reais) | Avaliação |
|---|---|---|---|
| **Landing** | Presença forte, prints reais, identidade clara e ritmo próprio. | Composição própria do balcão (sem repetir esqueleto do Brio): abertura assimétrica com **balcão interativo funcional**, **fita térmica de fechamento em escala real** + 3 números grandes + prints reais + bloco técnico API v1. | **9,2** — identidade própria e utilidade imediata acima da dobra. |
| **Venda rápida (PDV)** | Tela inicial acionável e densa na medida certa, alvos grandes. | Split 60/40 no desktop, barra flutuante + bottom sheet 40 px no celular, busca + leitor HID/câmera + pagamento misto + troco + fila offline. | **9,3** — rápida, legível e 100% operável sem mouse. |
| **Caixa do dia** | Fluxo claro de abertura e fechamento sem telas sobrando. | KPIs do turno, sangria/suprimento com histórico, conferência esperado × contado com justificativa e tabela imutável. | **9,0** — clara e sem jargão. |

## 5. Limites conhecidos (honestos)

1. **Impressora térmica física e gaveta RJ12:** o `EscPosDriver` gera bytes reais ESC/POS (incluindo corte `1D 56 42 00` e pulso `1B 70 00 19 FA`) e é testado unitariamente, mas **não foi validado em hardware físico** nesta sessão.
2. **Emissão fiscal (NFC-e / SAT / NF-e):** fora desta versão conforme limite explícito; apenas interface `FiscalEmitter` (`NullFiscalEmitter`) + aviso claro em todo recibo.
3. **Pix dinâmico / Maquininhas / Bling em produção:** não houve chamadas a APIs pagas/externas; o Pix BR Code estático é nativo e os pontos de extensão (`PaymentDriver`, `ErpConnector`, `/api/v1`, Webhooks HMAC) estão testados com fakes.
4. **CI remoto (GitHub Actions):** não houve `git push` nesta entrega; todos os comandos do workflow rodaram localmente com sucesso.
5. **Teste presencial com 3 lojistas:** ainda não realizado; a jornada de primeiro uso foi validada via automação Playwright (5,6 s).
