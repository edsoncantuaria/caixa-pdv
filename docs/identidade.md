# Identidade: Point Of Sale (P.O.S.)

Aprovada pelo Edson em 2026-12-04.

## Nome
- **Nome oficial:** **Point Of Sale** (marca curta **P.O.S.**)
- **Identificador / slug:** `pos` (`pos.edsondev.com.br`), sem acento.
- **Funcionamento em PT e EN:** reconhecido imediatamente nos dois idiomas; a interface do produto é 100% pt-BR (moeda `R$`, datas `dd/mm/aaaa`, fuso `America/Sao_Paulo`), e a documentação da API `/api/v1` e `README.md` atendem também em inglês.
- **Candidatos avaliados antes da escolha:** `Troco`, `Gaveta` e `Fita` (todos livres em GitHub e DNS, registrados em `docs/identidade-proposta.md`). O Edson optou por **Point Of Sale (P.O.S.)** pela clareza direta do propósito do produto.

## Logo (regra B6)
- **Caminho escolhido:** **A — Gaveta aberta** (dentre 3 caminhos explorados: A Gaveta aberta, B Fita de cupom, C Equilíbrio/Zero; prancha de teste em `docs/rascunhos/logos-teste.png`).
- **Conceito em uma frase:** a gaveta que abre no início do turno e fecha conferida no fim do dia.
- **Forma e regras:** quadrado arredondado (raio 16/64) em petróleo `#0E7478` (ou `#2DD4BF` no escuro AMOLED), duas faixas horizontais em branco (ou `#042F2E` no escuro) formando a frente da gaveta e puxador centralizado. Máximo 2 cores, sem gradiente, sem sombra, legível em 16 px.
- **Entregáveis em `design/logo/` e `public/brand/`:** `mark-light.svg`, `mark-dark.svg`, `mark-mono.svg`, `logo-light.svg`, `logo-dark.svg`, `logo-mono.svg`, `favicon.svg`, `icon-192.png`, `icon-512.png`, `icon-512-maskable.png`, `apple-touch-icon.png` e `og.png` (1280×640).

## Paleta e Tokens (Direção 1 — Petróleo & Balcão)
Fonte única em `design/tokens.json`, gerada para `resources/css/tokens.css` por `scripts/gen-tokens.mjs` e verificada no CI.

| Token | Claro | Escuro (AMOLED) | Contraste medido |
|---|---|---|---|
| `background` | `#F4F8F8` | `#000000` | Texto/fundo: 15,23:1 (claro) · 20,12:1 (escuro) |
| `foreground` | `#102325` | `#FAFAFA` | — |
| `card` | `#FFFFFF` | `#0A0A0A` | Apoio/cartão: 6,64:1 |
| `border` | `#D4E2E3` | `#1F1F1F` | — |
| `primary` | `#0E7478` | `#2DD4BF` | Botão: 5,54:1 (claro) · 7,77:1 (escuro) |
| `primary-foreground` | `#FFFFFF` | `#042F2E` | — |
| `primary-text` | `#0B5D60` | `#2DD4BF` | Sobre cartão: 7,64:1 (claro) · 10,64:1 (escuro) |
| `success` / `warning` / `destructive` / `info` | `#0A7F55` / `#B45309` / `#C81E1E` / `#0369A1` | `#34D399` / `#FBBF24` / `#F87171` / `#38BDF8` | 5,02:1 a 5,93:1 no claro |

**Por que Petróleo & Balcão:** distingue-se 100% do AestheticFlow (rosa `#ED5EA5`), `edsondev.com.br` (verde `#0b6b4f`) e Brio (amarelo `#F2C230`), sem colidir com verde (sucesso), âmbar (alerta) nem vermelho (cancelar/falta de caixa).

## Tipografia
- **Família única:** **Plus Jakarta Sans** (pesos 400, 500, 600, 700, 800, servida localmente via `@fontsource/plus-jakarta-sans` no bundle Vite — zero dependência de CDN externa).
- Títulos em 700–800 com tracking `-0.025em`; corpo 14 px/400; rótulos 12 px/700 em escrita normal (sem caixa alta com tracking largo); números sempre com `font-variant-numeric: tabular-nums`.

## Landing Page (composição própria do balcão)
- **Direção escolhida via Stitch:** Composição 1 (*Balcão Vivo*, `docs/rascunhos/stitch-landing-1.png`, projeto Stitch `15262992345300738189`), descartando a Composição 2 (*Fita & Balcão Editorial*, `stitch-landing-2.png`) por excesso de caixas de KPI antes da proposta de valor.
- **Refinamentos aplicados sobre o rascunho do Stitch:** troca para o nome e logo B6 do P.O.S., remoção de rótulos em caixa alta com tracking largo, correção de copy fiscal honesta (sem prometer emissão de NF-e) e balcão interativo 100% funcional em Alpine.js + fita térmica real de fechamento + capturas reais do sistema rodando.
