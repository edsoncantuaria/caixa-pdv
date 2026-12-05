# Revisão — Point Of Sale (P.O.S.)

Data: 2025-12-05 (rodada de padronização e acabamento comercial)

## Rubrica (0–10)

| Critério | Nota | Evidência |
|---|---:|---|
| Produto utilizável de ponta a ponta | 2.0 | Fluxos reais cobertos por E2E (cadastro→onboarding→venda mista→recibo→sangria→fechamento) e por feature tests (caixa/venda/estoque/NF-e/API). |
| UI/UX conferida em captura (estados/tamanhos) | 1.5 | Capturas geradas por script (`docs/screenshots/*`): landing desktop/mobile, PDV desktop/mobile, caixa, estoque, vendas, recibo, hero, og. E2E confere 360/768/1440 sem rolagem horizontal na landing. Não houve revisão visual humana minha das PNGs nesta rodada (limitação do agente). |
| Validações e testes (negativos/borda) | 1.7 | 55 testes PHPUnit / 311 asserções (positivos, negativos e borda: CPF/CNPJ, dinheiro, estoque concorrente, sangria>saldo, fechamento com diferença, idempotência, NF-e inválida/DOCTYPE/duplicada, auth/papéis, webhook HMAC). 19 testes E2E (axe, contraste calculado, reduced-motion, links/meta). |
| README + capturas + GIF no padrão | 1.7 | `README.md` (EN) + `README.pt-BR.md` (anatomia do padrão, tabela "O que valida" mapeada a testes, comandos reais). `docs/assets/preview.gif` (274 KB) + `docs/screenshots/hero.png` + `docs/screenshots/og.png` (1280x640) + capturas por superfície. |
| Código limpo e gates (`check` verde, CI) | 1.3 | `composer check` verde (Pint + PHPStan nível 5 + PHPUnit). CI (`.github/workflows/ci.yml`) roda o mesmo gate + build + E2E com artefato. Scripts padronizados em `composer.json`/`package.json`. `NfeImportController` extraído para `Domain/Nfe/NfeImportMapper` (controller < 300 linhas). Form Requests introduzidos (caixa + prévia NF-e). Gates de autorização centralizados. |
| Landing única com animação com função e teste | 0.8 | Landing "Fita do dia" (pt-BR/en) com animação-assinatura `hero-tape-print` (fita imprimindo) + reveal on scroll; respeita `prefers-reduced-motion`. E2E verifica animação ligada/desligada, contraste calculado, overflow 360/768/1440, links/âncoras, meta/OG/canonical/hreflang. |
| **Total** | **9.0** | Soma dos critérios; condicionado às ressalvas abaixo. |

## Comandos rodados (saída real resumida)

```sh
# auditoria do padrão
python3 /home/edson/Storage/Projetos/_padrao/auditar.py | grep pos
# -> pos: faltas antes da rodada = 9 (sem CONTRIBUTING/SECURITY/CODE_OF_CONDUCT/templates, sem quickstart+saída, sem what-it-validates, sem preview.gif, sem og.png em docs/screenshots, sem landing animada no gate)

systemd-run --user --scope -p MemoryMax=2G -p MemorySwapMax=0 vendor/bin/pint --test
# PASS

systemd-run --user --scope -p MemoryMax=2G -p MemorySwapMax=0 vendor/bin/phpstan analyse --memory-limit=512M
# [OK] No errors

systemd-run --user --scope -p MemoryMax=2G -p MemorySwapMax=0 php artisan test
# Tests: 55 passed (311 assertions)

systemd-run --user --scope -p MemoryMax=2G -p MemorySwapMax=0 npm run build
# ✓ built in 2.31s

systemd-run --user --scope -p MemoryMax=2G -p MemorySwapMax=0 npx playwright test e2e/screenshots.spec.ts
# 1 passed (24.6s)

bash scripts/make-preview-gif.sh
# GIF gerado: docs/assets/preview.gif (280913 bytes)

systemd-run --user --scope -p MemoryMax=2G -p MemorySwapMax=0 npx playwright test
# 3 skipped, 19 passed (43.3s)

systemd-run --user --scope -p MemoryMax=2G -p MemorySwapMax=0 composer check
# Pint PASS + PHPStan [OK] No errors + Tests: 55 passed (311 assertions)
```

## O que NÃO foi testado / limitações honestas

- **Revisão visual humana das capturas**: o agente não enxerga imagens; os PNG/GIF foram gerados e os caminhos listados, mas precisam ser abertos e conferidos por humano.
- **Impressora térmica / gaveta física**: driver ESC/POS e bytes de gaveta cobertos por teste unitário, sem validação em hardware real.
- **Confirmação automática de Pix**: não existe (por desenho); BR Code estático apenas.
- **NF-e assinatura digital/SEFAZ**: importação é local e não valida assinatura nem consulta SEFAZ (declarado no produto).
- **Conversão completa de todos os controllers para Form Request/Policy por recurso**: padrão demonstrado (Form Requests de caixa + NF-e; Gates centralizados). Migração completa dos demais controllers é evolução incremental (risco de regressão > benefício nesta rodada).
- **MySQL/PostgreSQL em runtime**: suíte roda em SQLite (`:memory:` / arquivo de e2e); compatibilidade por configuração `.env`, não exercitada nesta rodada.
- **CI não executado no GitHub Actions daqui**: workflow escrito/alinhado ao gate; execução real depende do runner do GitHub.

## Arquivos-chave desta rodada

- Higiene: `CONTRIBUTING.md`, `SECURITY.md`, `CODE_OF_CONDUCT.md`, `.github/*`, `AGENTS.md`, `composer.json` (scripts/check), `package.json` (scripts), `.env.example`.
- README/capturas: `README.md`, `README.pt-BR.md`, `docs/assets/preview.gif`, `docs/screenshots/*`, `e2e/screenshots.spec.ts`, `scripts/make-preview-gif.sh`.
- Código: `app/Domain/Nfe/NfeImportMapper.php`, `app/Http/Controllers/NfeImportController.php`, `app/Http/Requests/*`.
- Landing/animação: `resources/css/app.css`, `resources/js/app.js`, `resources/views/landing/index.blade.php`, `e2e/landing.spec.ts`.
- Decisões: `docs/decisions.md`.
