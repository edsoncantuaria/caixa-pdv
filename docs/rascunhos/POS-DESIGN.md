# Design System & UX Blueprint — Point Of Sale (P.O.S.)

Contexto extraído de referências reais baixadas (`docs/rascunhos/refs/`: Square POS, Shopify POS, Lightspeed Retail, Dribbble POS Cashier).

## Identidade Visual
- Marca: **Point Of Sale (P.O.S.)** — logo geométrico de gaveta aberta (`#0E7478` claro / `#2DD4BF` escuro AMOLED).
- Paleta Petróleo & Balcão:
  - Background claro: `#F4F8F8` | Card: `#FFFFFF` | Foreground: `#102325` | Muted Foreground: `#476164` | Border: `#D4E2E3`
  - Primary: `#0E7478` | Primary Foreground: `#FFFFFF` | Primary Text: `#0B5D60`
  - Success: `#066E49` | Warning: `#9A4306` | Destructive: `#B91C1C` | Info: `#036091`
  - Dark AMOLED: Background `#000000`, Card `#0A0A0A`, Border `#1F1F1F`, Primary `#2DD4BF`, Primary Foreground `#042F2E`
- Tipografia única: **Plus Jakarta Sans** (400, 500, 600, 700, 800) com `tabular-nums` em todos os valores. Sem caixa alta com tracking largo.
- Ícones: **Lucide** (traço 2) em todos os itens de navegação, ações e categorias.

## Padrões de Usabilidade de POS (Square + Shopify POS + Lightspeed)
1. **Rail lateral compacto com ícones** (ou menu limpo com ícones que nunca estoura a altura de 900px) para maximizar a área de venda.
2. **Cards de produto visuais e táteis:** faixa/ícone discreto por categoria, preço forte em `primary-text`, estoque discreto, e **badge de quantidade ativa (`2×`)** diretamente no card quando o item está na sacola.
3. **Sacola limpa com divulgação progressiva (sem poluir o painel):** lista de itens com controles `+` / `−` de toque grande (>= 36px), botões discretos `+ Desconto` e `+ Cliente` que expandem sob demanda, subtotal/total limpos e **um único botão gigante "Cobrar R$ XX,XX (F4)"** ancorado na base.
4. **Tela/Modal de Cobrança dedicada (Tender Screen):** ao clicar em Cobrar, abre modal espaçoso com formas de pagamento em blocos táteis grandes (Pix com QR, Dinheiro com cédulas rápidas e teclado numérico, Débito, Crédito, Vale, Outro), barra de pagamento misto (*Pago* vs *Falta pagar*), **Troco em destaque gigante** e botão **"Confirmar venda (Enter)"**.
5. **Conferência de caixa tátil:** calculadora rápida de cédulas/moedas no fechamento Z somando automaticamente o contado em dinheiro.
