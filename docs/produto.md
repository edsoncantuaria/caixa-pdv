# Produto: Point Of Sale (P.O.S.)

## 1. Pessoa-alvo concreta
**Marina**, dona de um pequeno comércio de balcão (café, loja de bairro, barbearia, quiosque, lanchonete ou ateliê, enquadrada como MEI ou microempresa).
- **Onde usa:** no computador/tablet fixo do balcão e no celular quando está na feira ou fora da loja.
- **Como faz hoje:** anota vendas em caderno ou planilha, confere a gaveta no fim do expediente de cabeça, envia comprovante digitado no WhatsApp e não sabe com clareza se o caixa bateu ou qual produto está acabando.
- **O que perde:** diferença recorrente na gaveta sem explicação, venda de item sem estoque, tempo perdido somando Pix/dinheiro/cartão na mão e dificuldade para integrar com ERP/planilhas quando cresce.

## 2. Jornada em 5 verbos
**Abre. Vende. Emite. Fecha. Conecta.**
1. **Abre:** registra o fundo de troco na gaveta e define o operador do turno.
2. **Vende:** busca rápida ou código de barras (USB HID / câmera), desconto, pagamento misto (Pix + dinheiro + cartão) e troco instantâneo — 100% operável por teclado ou toque, inclusive offline (PWA).
3. **Emite:** recibo térmico 58/80 mm, PDF A4 ou link público sem login pronto para WhatsApp, sempre com aviso *"Comprovante interno de venda — não é documento fiscal"*.
4. **Fecha:** sangria e suprimento com motivo, conferência esperado × contado por forma de pagamento (com modo cego opcional), justificativa obrigatória para diferença e histórico imutável.
5. **Conecta:** API REST `/api/v1` (OpenAPI 3.1), tokens por escopo, webhooks assinados (HMAC-SHA256) e drivers plugáveis.

## 3. Primeiro uso em menos de 2 minutos
1. Criar conta do dono (`/criar-conta`) com nome da loja, e-mail, senha forte e PIN opcional.
2. Seguir os 3 passos guiados (`/primeiros-passos`): salvar dados/chave Pix, cadastrar o primeiro produto e informar o fundo de troco.
3. Cair direto na tela **Venda rápida** (`/pdv`) com caixa aberto e produto pronto para vender.

## 4. Uso no dia 30 (motivo real para voltar)
- Abertura e fechamento diário com histórico imutável de diferenças.
- Alerta automático de estoque mínimo no balcão e nos relatórios.
- Relatórios por período (faturamento, formas de pagamento, mais vendidos, ticket médio) e acompanhamento do limite anual do MEI (R$ 81.000,00 configurável).
- Integrações vivas via API `/api/v1` e webhooks para planilhas, automações ou ERP.

## 5. Modo solo primeiro + portabilidade total
- A dona opera sozinha desde o minuto zero; equipe (gerente/caixa) e troca rápida por PIN ficam em **Configurações**.
- Importação CSV, exportação CSV/PDF, exportação completa em JSON, backup consistente SQLite (`VACUUM INTO`) e exclusão permanente da conta.

## 6. Teste de reprovação (Parte A)
- Dá para esgotar o sistema em 3 telas? **Não** (Landing, Auth/Onboarding, Venda rápida, Caixa do dia, Vendas/Recibos + link público, Estoque, Relatórios, Integrações/API, Configurações).
- A demo só funciona com dados do seed? **Não** — qualquer pessoa cria conta limpa e vende no mesmo minuto.
- Há motivo para abrir amanhã? **Sim** (turno diário, estoque, fechamento e limite MEI).
- Falta login, persistência, estado vazio/erro ou fluxo de ponta a ponta? **Não.**
- A tela principal é um CRUD sem decisão de produto? **Não** — a tela principal é um terminal de venda rápida com atalhos, leitor, pagamento misto, troco e fila offline.
