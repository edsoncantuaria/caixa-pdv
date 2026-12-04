# Identidade visual: Papel Térmico e Tinta

Conceito: o produto é um balcão que imprime fita. Papel quente, tinta quase preta e uma cor de carimbo (terracota). A fita térmica serrilhada é o motivo recorrente: comanda do PDV, recibo do fechamento, painel das telas de acesso e a landing.

Fonte da verdade: `design/tokens.json`. `npm run tokens` gera `resources/css/tokens.css` e valida contraste WCAG AA. `npm run check` roda tokens e o lint de textos.

## Marca
- Logo: recibo de papel com borda serrilhada, duas linhas de tinta e uma barra terracota de total, sobre quadrado arredondado terracota. Gerado por `npm run logo` (`scripts/gen-logo.mjs`) em SVG, PNG, favicon, PWA e OG (`public/brand/`).
- Nome: "Point Of Sale" (P.O.S.). Funciona em PT e EN sem tradução.

## Cores (claro / escuro)
| Token | Claro | Escuro | Uso |
|---|---|---|---|
| `background` | `#F7F4EE` | `#12100E` | Papel / fundo |
| `foreground` | `#171614` | `#F3EEE4` | Tinta / texto |
| `primary` | `#C43E1C` | `#E2593A` | Ação principal, carimbo |
| `primary-text` | `#9F2E12` | `#F08A6C` | Links e texto de marca |
| `success` | `#0D6E48` | `#4ADE9A` | Caixa batido, troco |
| `warning` | `#9A4306` | `#F5B14C` | Estoque baixo |
| `destructive` | `#B91C1C` | `#F28B82` | Sangria, diferença, apagar |
| `info` | `#1D5F8A` | `#7CB8E8` | Avisos neutros |
| `rail` | `#171614` | `#0B0A09` | Trilho lateral escuro |

## Tipografia
IBM Plex Sans (interface) e IBM Plex Mono (recibo, atalhos, números de fita), servidas localmente via `@fontsource`.

## Forma
Raios: 4 / 8 / 12 / 16 / 20 (sheet) / pill. Cartões 16, botões 8, campos 8. Divisórias tracejadas em tudo que é "papel".

## Regras de composição
- Cada tela de acesso e a landing têm composição própria do produto; nada de hero centralizado com selo nem moldura de aparelho.
- Nenhum dado de teste aparece nas telas. Credenciais de demo ficam no README e no seed.
- Sem emoji em UI, sem gradiente decorativo, sem glow.
