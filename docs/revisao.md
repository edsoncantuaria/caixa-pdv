# Revisão honesta (código, UX e notas): v0.2.1

Régua: meta final >= 9,3, profundidade >= 9,0, acabamento visual >= 9,0. Notas dadas só pelo que foi verificado nesta máquina.

| Eixo | Nota | Justificativa |
|---|---:|---|
| **Profundidade de produto** | **9,3** | Ciclo completo de balcão (abertura, sangria, suprimento, fechamento imutável com conferência ao vivo, venda mista, estoque, recibos 58/80 mm, PDF, link público, Pix BR Code, relatórios, papéis, PIN, TOTP, auditoria, backup, API v1 e webhooks). Novo na v0.2.0: recuperação de senha real por e-mail com link de uso único. |
| **Acabamento visual** | **9,1** | Identidade Papel Térmico e Tinta em todas as telas. PDV, fechamento, landing e telas de acesso partiram de protótipos Stitch validados. Estoque (tabela com nível, painéis laterais), relatórios (gráfico diário, atalhos de período, limite MEI em barra), modal de cobrança, configurações, integrações e vendas foram redesenhados direto no código, seguindo o sistema do Stitch: as gerações no Stitch de Estoque, Relatórios e Mobile deram timeout (Estoque duas vezes) e não retornaram. Tema escuro conferido no PDV e no fechamento. |
| **Engenharia e verificação** | **9,4** | 15 testes PHPUnit (97 asserções), Pint e Larastan nível 5 sem erros, 2 e2e Playwright com `axe` em 13 telas e estados sem violação séria, garantia automática de que nenhum `alert`/`confirm` nativo aparece, Lighthouse mobile 98 a 100 nas páginas públicas, container Docker com pico de 55,5 MiB sob 192 MiB. |
| **Nota final** | **9,3** | Meta atingida. |

## Limites que continuam
- O Stitch não gerou as telas de Estoque, Relatórios e Mobile (timeouts repetidos); elas seguem o design system dele, mas não têm protótipo aprovado por rodada.
- Lighthouse medido só nas páginas públicas; telas autenticadas cobertas pelo `axe`.
- `EscPosDriver` não foi validado em impressora térmica 80 mm com gaveta real.
- Pix é BR Code estático: o recebimento é confirmado pelo lojista no app do banco.
- `resources/js/app.js` concentra `posTerminal` e `landingCounter`; vale modularizar numa versão futura.

## Defeito encontrado e corrigido nesta revisão
O `vendor` do worktree era um symlink para o checkout principal, então testes anteriores rodaram o PHP do checkout principal. Corrigido com cópia real e testes rodados de novo.

## Rodada de polimento v0.2.1 (auditoria visual e de UX)
Método: app local com o seed, capturas Playwright em 1440 e 390 de todas as telas autenticadas, mais PDV com sacola e modal de cobrança, e medição de rolagem horizontal por tela.

Problemas reais encontrados e corrigidos:
- Estoque e Fechamento de caixa rolavam na horizontal no celular (430 e 448 px em tela de 390). Causa: tabela dentro de grid/flex sem `min-w-0`/`minmax(0,1fr)` e colunas largas demais.
- PDV mobile: placeholder da busca cortado ("Buscar ou bipar có"), status em duas linhas, botões Scanner e Gaveta ocupando largura, cards altos com nome quebrado palavra por palavra, selo de estoque baixo sobreposto ao nome.
- Barra de navegação mobile só com texto; agora com ícones.
- Relatórios: poucas barras largas e sem valor, com espaço vazio; agora com valor e data por barra até 14 dias.
- Plural errado na barra da sacola ("item(ns)").

Stitch: uma geração da tela de venda mobile funcionou na primeira tentativa (projeto da landing do POS). Serviu de inspiração para a linha de status única, busca com scanner só em ícone, cards compactos com preço e aviso de estoque na mesma linha. Não copiei a fita de recibo fixa no topo (ocupa altura do catálogo; a sacola já tem barra e bottom sheet) nem os produtos de exemplo. Estoque, Relatórios e Fechamento não foram prototipados nesta rodada; os ajustes vieram de julgamento próprio sobre as capturas.

Verificado: Pint, Larastan, `npm run check`, 15 testes PHPUnit (97 asserções), 2 e2e Playwright (axe sem violação séria nas telas cobertas e nova checagem de rolagem horizontal em 7 telas a 390 px). Capturas do README e da landing regeneradas pelo e2e.

Não verificado / limites desta rodada: modo escuro não foi revisado de novo; tablet (768 px) não foi auditado; sem teste em aparelho real nem com leitor de tela; Lighthouse não foi rodado de novo.
