# Relatório de verificação — v0.2.0

Data: 2026-12-04. Medições executadas nesta máquina (Linux, PHP 8.5.4, Node 24, Google Chrome local, Docker 29.9.3). O que não foi exercitado está em "Limites conhecidos".

## 1. Testes e verificação automatizada

| Verificação | Resultado | Comando |
|---|---|---|
| PHPUnit (dinheiro, Pix BR Code, TOTP, ESC/POS, ciclo de caixa, pagamento misto, idempotência, estoque, cancelamento, papéis, PIN, isolamento entre lojas, PDF, link público, API com escopos, webhooks HMAC, recuperação de senha) | **15 testes, 97 asserções, 100% passam** | `php artisan test` |
| Estilo (Laravel Pint) | **0 violações** | `vendor/bin/pint --test` |
| Análise estática (Larastan nível 5) | **0 erros** | `vendor/bin/phpstan analyse --memory-limit=512M` |
| Tokens WCAG AA, CSS sincronizado, lint de textos | **0 violações** | `npm run check` |
| Playwright E2E + `axe` (WCAG 2.1 A/AA) | **2 suítes passam**: jornada completa (cadastro, onboarding, venda mista, recibo, sangria, fechamento com confirmação do sistema; garante que nenhum `alert`/`confirm` nativo aparece) e 13 telas/estados no `axe` com **0 violações sérias ou críticas** (inclui painel de ajuste de estoque e modal de confirmação) | `npx playwright test` |

## 2. Lighthouse mobile (servidor local, páginas públicas)

| Tela | Desempenho | Acessibilidade | Boas práticas | SEO |
|---|---:|---:|---:|---:|
| Landing (`/`) | 99 | 98 | 100 | 100 |
| Entrar (`/entrar`) | 100 | 100 | 100 | 100 |
| Criar conta (`/criar-conta`) | 100 | 100 | 100 | 100 |

As telas autenticadas passam pelo `axe` no Playwright, mas o Lighthouse não foi executado nelas.

## 3. Memória e carga em container Docker (limites da VPS `edsondev`)

Imagem construída do `Dockerfile` desta versão (247,6 MB) e executada com `--memory=192m --memory-swap=192m --cpus=0.25 --pids-limit=100 --read-only --tmpfs /tmp:size=32m,mode=1777 --cap-drop=ALL --security-opt=no-new-privileges`.

- `GET /health`: `{"status":"ok","db":"ok","version":"0.2.0"}`
- Carga: **600 requisições** (200 em cada uma de `/`, `/entrar` e `/criar-conta`, 4 em paralelo): **600 respostas 200, 0 falhas**.
- `docker stats`: **49,09 MiB / 192 MiB (25,6%)**.
- **Pico (`/sys/fs/cgroup/memory.peak`):** `58.200.064` bytes (**55,5 MiB**, menos de 30% do teto).

## 4. Comparação lado a lado com `agendaf.com.br`

| Tela | Referência (`agendaf.com.br`) | Point Of Sale v0.2.0 (prints reais) | Avaliação |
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
