# Proposta de identidade, design system, nome e logo (Etapa B)

> **Nota sobre o Stitch:** nesta sessão do `agy`, as ferramentas MCP do servidor `stitch` não foram carregadas/expostas no ambiente de execução (e conforme os limites da seção 6, nenhuma configuração em `~/.config` foi alterada). Para não travar a comparação visual na parada da Etapa B, o briefing exato está pronto abaixo e as **3 direções de design system** foram aplicadas à mesma tela-chave (**Venda rápida**) em HTML/CSS com os tokens reais e renderizadas em 1440×900 e 390×844 via Chrome headless (`docs/rascunhos/`). Se quiser que eu gere/valide as 3 propostas também no Stitch após reconectar o MCP, basta avisar antes de seguirmos para a Etapa C.

---

## 1. Briefing curto de identidade (pronto para Stitch ou implementação direta)

- **Pessoa-alvo:** dona ou dono de loja pequena, MEI, quiosque, barbearia, lanchonete ou ateliê no Brasil, que atende no balcão (computador, tablet ou celular) e hoje fecha o caixa em caderno ou planilha, perdendo tempo para descobrir diferenças e sem conseguir integrar com outras ferramentas.
- **Tom:** direto, caloroso, de balcão (segunda pessoa, verbos de ação, zero jargão técnico no caixa; jargão técnico só na área de Integrações/API).
- **3 adjetivos:** **rápido**, **claro**, **confiável**.
- **O que evitar:** visual de ERP corporativo cinza antigo, gradiente roxo genérico, cards idênticos sem hierarquia, emojis na UI, texto em caixa alta com tracking largo, cores já usadas no portfólio (rosa/azul do AestheticFlow, verde `#0b6b4f` do `edsondev`, amarelo `#F2C230` do Brio, argila `#E8825A`).
- **Referências:** gramática visual do AestheticFlow (claro tingido pela marca + cartão branco + escuro AMOLED `#000000`/`#0A0A0A`, raios 6→40 px, barra inferior flutuante no celular e lateral no desktop, uma família tipográfica); fluxos de PDV do Square POS (60/40, pagamento misto com saldo vivo, cédulas rápidas de troco) e Lightspeed (turno obrigatório, conferência cega opcional).

---

## 2. Comparação das 3 direções de Design System (aplicadas à tela Venda rápida)

Provas visuais geradas em `docs/rascunhos/`:
- Direção 1 (Petróleo): `venda-d1-petroleo-1440.png` e `venda-d1-petroleo-390.png`
- Direção 2 (Terracota): `venda-d2-terracota-1440.png` e `venda-d2-terracota-390.png`
- Direção 3 (Grafite & Vermelho-Selo): `venda-d3-carmim-1440.png` e `venda-d3-carmim-390.png`

| Critério | Direção 1 — Petróleo & Balcão *(Recomendada)* | Direção 2 — Terracota & Papel | Direção 3 — Grafite & Vermelho-Selo |
|---|---|---|---|
| **Cor de marca (claro / escuro)** | `#0E7478` / `#2DD4BF` (`primary-text` `#0B5D60`) | `#C2410C` / `#FB923C` (`primary-text` `#9A3412`) | `#BE123C` / `#FB7185` (`primary-text` `#9F1239`) |
| **Fundo claro / texto** | `#F4F8F8` / `#102325` | `#FBF6F3` / `#261712` | `#F7F6F5` / `#161618` |
| **Tipografia (família única)** | **Plus Jakarta Sans** (400–800, `tabular-nums`) | **DM Sans** (400–800, `tabular-nums`) | **Space Grotesk** (400–700, `tabular-nums`) |
| **Contraste WCAG (medido)** | Texto/fundo **15,23:1** · Botão **5,54:1** · `primary-text` **7,64:1** · Escuro **7,77:1** | Texto/fundo **16,13:1** · Botão **5,18:1** · `primary-text` **7,31:1** · Escuro **8,34:1** | Texto/fundo **16,74:1** · Botão **6,29:1** · `primary-text` **8,02:1** · Escuro **7,19:1** |
| **Separação de status** | **Excelente:** petróleo não colide com verde (sucesso), âmbar (alerta) nem vermelho (cancelar/falta no caixa) | **Boa com cuidado:** terracota fica próximo de laranja/alerta; exige `warning` bem separado | **Fraca para caixa:** vermelho-selo aproxima-se visualmente de `destructive` (cancelamento e falta no caixa) |
| **Legibilidade de valores no celular** | Alta: preços em `#0B5D60` e total em `#102325` têm leitura imediata sob luz de loja | Alta e acolhedora, ótima para café/ateliê/feira | Alta em números grandes, mas mais agressiva em uso prolongado de 8h |
| **Distância do portfólio** | 100% distinta de rosa (AestheticFlow), verde `#0b6b4f` (edsondev) e amarelo (Brio) | Distinta, porém lembra o tom argila da tentativa antiga de agenda | 100% distinta do portfólio |

**Recomendação:** **Direção 1 (Petróleo & Balcão + Plus Jakarta Sans)** — melhor equilíbrio entre calma visual para 8 horas de balcão, legibilidade de valores e separação semântica limpa entre a cor de marca e os alertas de falta/cancelamento no fechamento do caixa.

---

## 3. Três candidatos de nome (regra B7)

Checagens executadas em 2026-12-04 (`gh api repos/edsoncantuaria/<slug>`, `dig <slug>.edsondev.com.br` e busca web):

| Candidato | Significado / apelo PT-BR | Como soa em EN | Disponibilidade verificada | Veredito |
|---|---|---|---|---|
| **Troco** (`troco`) | Palavra mais natural do balcão brasileiro (fundo de troco, passar o troco, caixa batendo). 5 letras, sem acento. | *TROH-koh* — neutro, fácil de ler, sem sentido negativo. | Repo `edsoncantuaria/troco`: **livre** · `troco.edsondev.com.br`: **livre** · Busca web: nenhum PDV dominante com esse nome. | **Recomendado** |
| **Gaveta** (`gaveta`) | Objeto concreto do caixa ("abrir a gaveta", "conferir a gaveta"). 6 letras, sem acento. | *gah-VEH-tah* — neutro, sem sentido negativo. | Repo `edsoncantuaria/gaveta`: **livre** · `gaveta.edsondev.com.br`: **livre** · Busca web: nenhum PDV dominante com esse nome. | Muito forte |
| **Fita** (`fita`) | Remete à fita de caixa / bobina térmica / fita-detalhe do fechamento Z. 4 letras, sem acento. | *FEE-tah* — curto, fácil de pronunciar, sem sentido negativo. | Repo `edsoncantuaria/fita`: **livre** · `fita.edsondev.com.br`: **livre** · Busca web: nenhum PDV dominante com esse nome. | Viável (mais técnico/retrô) |

*(Limite honesto: INPI e domínios `.com.br` não foram consultados.)*

---

## 4. Três caminhos de logo (regra B6)

Arquivos vetoriais em `docs/rascunhos/` e prancha de teste (`96 / 48 / 32 / 16 px`, monocromática e AMOLED) em `docs/rascunhos/logos-teste.png`:

| Caminho | Conceito em uma frase | 16 px | P&B e AMOLED | Veredito |
|---|---|---|---|---|
| **A. Gaveta aberta** (`logo-a-gaveta.svg`) | A gaveta que abre no turno e fecha conferida no fim do dia. | **Muito legível:** duas faixas + puxador central não borram. | Excelente | **Recomendado** (combina especialmente com *Troco* ou *Gaveta*) |
| **B. Fita de cupom** (`logo-b-fita.svg`) | Do cupom emitido ao caixa conferido. | Legível, mas os dentes da base ficam pequenos em 16 px. | Boa | Muito bom (combina com *Fita*) |
| **C. Equilíbrio / Zero** (`logo-c-equilibrio.svg`) | Entradas e saídas em equilíbrio, diferença zero no fechamento. | Muito legível e geométrico. | Excelente | Forte, mas um pouco mais abstrato para lojista de bairro |

---

## 5. Decisão de stack para a Etapa C (para validar junto)

Para a Etapa C em Laravel 13 (PHP 8.3+/8.5, SQLite WAL com opção MySQL/Postgres, container <= 192 MB na VPS):
- **Proposta:** **Laravel 13 + Inertia.js (React ou Vue) OU Livewire 3 + Alpine.js** — recomendação: **Livewire 3 + Alpine.js + Vite/Tailwind v4** (ou **Inertia + React** se preferir SPA mais rica para a fila offline PWA). Na verdade, para **venda rápida offline-first (PWA + IndexedDB + atalhos de teclado instantâneos sem ida ao servidor a cada item bipado)**, **Inertia.js + React + Vite** dá controle total do estado local do carrinho/fila offline no cliente, mantendo 100% do backend, autenticação, Policies, validação, filas, agendador, API `/api/v1` e PDF em **Laravel 13**. E cabe com folga em <= 192 MB com FrankenPHP ou `php-fpm` + servidor leve (sem SSR Node no container).
