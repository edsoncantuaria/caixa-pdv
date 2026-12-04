# Pesquisa de mercado, referências, integrações e legislação

Pesquisa da Etapa A (2026-12-04) para definir escopo, arquitetura plugável, decisões de UX e limites legais do PDV com abertura e fechamento de caixa em Laravel.

---

## 1. Produtos reais estudados (14 produtos + 3 bibliotecas de UI)

### Internacionais
1. **Square POS** — Referência mundial de PDV para pequeno varejo e balcão. *Aproveitar:* layout 60/40 (catálogo à esquerda, sacola/cupom fixo à direita), abertura/fechamento de gaveta com *paid in / paid out*, relatório X (parcial) e Z (fechamento travado), conferência cega (*blind close*) opcional, pagamento dividido com saldo restante ao vivo, botões rápidos de cédula para troco. *Não copiar:* dependência de hardware proprietário Square e ecossistema fechado de pagamentos.
2. **Lightspeed Retail (X-Series / antigo Vend)** — Forte em varejo físico com estoque e controle de turno. *Aproveitar:* turno obrigatório aberto antes de vender, histórico imutável por turno/operador, contagem cega configurável por papel, variações simples de produto, inventário/ajuste com motivo. *Não copiar:* complexidade de multi-filial enterprise nas primeiras telas.
3. **Toast POS** — Referência em alta velocidade de balcão e controle rígido de gaveta. *Aproveitar:* estados claros de caixa (aberto, fechado), permissões granulares para cancelamento/sangria/desconto, auditoria por operador com PIN rápido. *Não copiar:* fluxo de salão/mesas/cozinha/gorjetas (fora do foco varejo/MEI).
4. **SumUp** — Microcomerciante e feira. *Aproveitar:* onboarding instantâneo, tela móvel enxuta com alvos de toque grandes, venda em 2 toques. *Não copiar:* ausência de conferência estruturada de gaveta e sangria/suprimento.
5. **Zettle (PayPal)** — Pequena loja e quiosque. *Aproveitar:* recibo digital compartilhável por link/mensagem logo após a venda, catálogo visual limpo com busca instantânea. *Não copiar:* fechamento reduzido a soma simples sem conferência esperado × contado.

### Brasil
6. **Bling PDV** — ERP nuvem líder em PMEs brasileiras. *Aproveitar:* baixa automática de estoque na venda, importação/exportação CSV, API REST documentada com webhooks. *Não copiar:* interface densa de ERP antigo com excesso de abas e campos fiscais obrigatórios na tela de venda rápida.
7. **Olist Tiny (antigo Tiny ERP)** — Muito forte em estoque centralizado e hub de integrações. *Aproveitar:* modelo de eventos de estoque (entrada, saída, ajuste, balanço) com saldo rastreável e integração via API/webhooks. *Não copiar:* foco predominante em e-commerce/etiquetas de despacho.
8. **Nuvemshop (Nuvem)** — Referência brasileira em clareza de UX para pequeno lojista. *Aproveitar:* linguagem direta em português sem jargão técnico, onboarding guiado, estados vazios acionáveis. *Não copiar:* fluxo de loja virtual (checkout em múltiplas etapas) em vez de venda de balcão.
9. **Hiper** — PDV popular no pequeno/médio varejo físico brasileiro. *Aproveitar:* atalhos de teclado no caixa (F2 buscar, F4 finalizar, F6 desconto, Esc cancelar), operação resiliente quando a internet cai, suporte a leitor de código de barras USB HID e impressora 58/80 mm. *Não copiar:* visual desktop legado pesado e dependência de instalador Windows.
10. **Colibri / Linx (Microvix)** — Padrão de mercado em varejo tradicional e alimentação. *Aproveitar:* rastreabilidade rigorosa de sangria, suprimento, cancelamento com motivo e troca rápida de operador por PIN. *Não copiar:* custo de implantação, telas carregadas e acoplamento a TEF dedicado local.
11. **Mercado Pago Point (Point API)** — Referência moderna de maquininha integrada via nuvem no Brasil. *Aproveitar:* modelo de driver de pagamento *cloud-to-terminal* (PDV envia intenção via REST, confirmação volta por webhook) — excelente como interface de extensão. *Não copiar:* travamento a uma única adquirente.
12. **Stone (TEF API / Smart POS)** — Forte em software houses no varejo físico. *Aproveitar:* separação limpa entre registro da venda e captura do pagamento, com suporte a múltiplas parcelas/formas na mesma venda. *Não copiar:* exigência de homologação proprietária para começar a vender.
13. **Cielo (Cielo LIO / Smart / TEF)** — Ampla aceitação de bandeiras e vales (VR/VA). *Aproveitar:* incluir "Vale / Outro" nas formas de pagamento configuráveis e manter a interface de provedor de pagamento desacoplada. *Não copiar:* dependência de app embarcado na maquininha.

### Referências de UI e Fluxos
14. **Mobbin, Refero e Page Flows (fluxos de POS e checkout)** — Padrões consolidados em apps reais:
    - **Split-screen 60/40 no desktop/tablet:** catálogo/busca à esquerda, cupom ativo + total + botão "Cobrar" fixos à direita.
    - **Bottom bar / bottom sheet no celular:** catálogo em lista/grade limpa e barra flutuante com quantidade de itens + total que abre o resumo/pagamento em *sheet* (cantos 40 px).
    - **Pagamento misto com ledger vivo:** exibe *Total*, *Pago* e *Falta pagar* em tempo real; quando o saldo zera (ou sobra em dinheiro), destaca o **Troco** em tipografia grande e alto contraste.
    - **Recuperação sem perda de carrinho:** erro de pagamento ou estoque nunca apaga os itens já bipados.

---

## 2. Matriz: recurso × mercado × nosso produto

| Recurso | Square / Lightspeed | Bling / Tiny | Hiper / Linx | SumUp / Zettle | Nosso produto (v0.1.0) |
|---|---|---|---|---|---|
| Abertura com fundo de troco | Sim | Parcial | Sim | Não | **Sim** (obrigatório por turno) |
| Sangria e suprimento com motivo | Sim | Parcial | Sim | Não | **Sim** (com teto por papel e auditoria) |
| Fechamento esperado × contado por forma | Sim | Parcial | Sim | Não | **Sim** (com conferência cega opcional e justificativa) |
| Histórico imutável de caixas fechados | Sim | Sim | Sim | Básico | **Sim** (bloqueio no banco + relatório Z) |
| Venda rápida (busca, código de barras, atalhos) | Sim | Sim | Sim | Sim | **Sim** (100% operável sem mouse + toque) |
| Pagamento misto + cálculo de troco rápido | Sim | Sim | Sim | Parcial | **Sim** (múltiplas formas + cédulas rápidas) |
| Cancelamento com motivo e estorno de estoque | Sim | Sim | Sim | Básico | **Sim** (permissão por papel + auditoria) |
| Estoque simples + variações + alerta mínimo | Sim | Sim | Sim | Básico | **Sim** (baixa atômica com lock + inventário) |
| Recibo PDF + térmico 58/80 mm + link WhatsApp | Sim | Parcial | Sim | Sim | **Sim** (PDF A4, térmico 58/80 mm, link público, reimpressão) |
| Pix BR Code (QR + Copia e Cola) | Não (EUA) | Parcial | Sim | Sim | **Sim** (BR Code EMV estático nativo + interface PSP) |
| Operador rápido por PIN + papéis no backend | Sim | Parcial | Sim | Não | **Sim** (dono, gerente, caixa; PIN 4-6 dígitos) |
| Modo offline com fila de sincronização (PWA) | Sim | Não | Sim (desktop) | Parcial | **Sim** (PWA + fila IndexedDB + sync idempotente) |
| API REST `/api/v1` + OpenAPI + Webhooks HMAC | Sim | Sim | Parcial | Parcial | **Sim** (pilar "plugável em tudo", escopos e retentativa) |
| Drivers plugáveis (impressora, pagamento, fiscal, ERP) | Parcial | Parcial | Fechado | Fechado | **Sim** (interfaces estáveis + drivers fake testados) |
| Emissão fiscal (NFC-e / SAT) | Não (EUA) | Sim | Sim | Não | **Fora da v0.1.0** (ponto de extensão + aviso explícito) |

---

## 3. O que faz sentido colocar junto, o que dá para fazer e o que é possível integrar

| Item / Integração | Viabilidade real (Web/Laravel) | Esforço | Valor de uso | Riscos e limites reais | Decisão na v0.1.0 |
|---|---|---|---|---|---|
| **Impressora térmica 58/80 mm via impressão do SO (`@media print` + PDF)** | **Alta.** Funciona em qualquer navegador, OS, USB, rede ou Bluetooth pareado. | Baixo | Altíssimo | Exibe diálogo de impressão do SO (1 clique extra). | **Entra completo** (layouts 58 mm, 80 mm e A4 PDF). |
| **Impressora térmica ESC/POS direta (WebUSB / WebSerial / Rede RAW 9100)** | **Média.** WebUSB/WebSerial só funcionam em Chromium (Chrome/Edge) sob HTTPS; no Windows o driver nativo trava WebUSB (exige Zadig) e Safari/Firefox não suportam. Rede TCP 9100 funciona bem quando self-hosted na rede local. | Médio | Alto | Sem impressora física aqui para validar hardware real; comportamento varia em clones baratos. | **Entra via arquitetura de drivers:** gerador ESC/POS real (bytes + corte + kick de gaveta) + driver WebSerial/WebUSB no front + driver Rede/Bridge + Fake testado em unit/feature. Marcado como não validado em hardware físico. |
| **Gaveta de dinheiro (RJ12 via kick ESC/POS `1B 70 00 19 FA`)** | **Média.** Depende da impressora térmica conectada por ESC/POS. | Baixo (junto com ESC/POS) | Médio-Alto | Não há leitura confiável de sensor de gaveta aberta na web; só disparo do pulso. | **Entra no driver ESC/POS** (comando `kickDrawer()` + botão "Abrir gaveta" auditado como *No Sale*). |
| **Leitor de código de barras USB HID (modo teclado)** | **Altíssima.** Funciona em qualquer navegador sem driver; basta capturar rajada rápida + Enter globalmente. | Baixo | Altíssimo | Pode interferir se o usuário estiver digitando em outro campo; resolver com detecção de cadência e atalho de foco (`F2`). | **Entra completo** (listener global + foco automático). |
| **Leitor de código de barras pela câmera (`BarcodeDetector` + fallback)** | **Alta.** `BarcodeDetector` é nativo no Chrome/Android/macOS; em Firefox/Safari/Windows precisa fallback leve ou entrada manual. | Médio | Alto (celular/feira) | Requer HTTPS e permissão de câmera; luz fraca reduz leitura. | **Entra completo** (driver câmera com `BarcodeDetector` nativo + degradação limpa quando indisponível). |
| **Balança de balcão (Toledo/Filizola via WebSerial)** | **Média-Baixa.** Só Chromium, exige cabo RS-232/USB, baud rate específico e protocolo de cada fabricante. | Alto | Nicho (hortifrúti/açougue) | Impossível validar sem balança física; alta fragilidade de protocolo. | **Fora da v0.1.0** (suporte a produto vendido por unidade/kg com quantidade decimal já entra; WebSerial de balança fica documentado no roadmap). |
| **Pix BR Code estático (EMV QRCPS-MPM + CRC16)** | **Altíssima.** 100% determinístico, offline-capable no servidor, padrão aberto do Banco Central. | Baixo | Altíssimo | **Não confirma pagamento automaticamente** — operador confere no app do banco. | **Entra completo** (com validação contra vetor padrão do Bacen + QR SVG + Copia e Cola). |
| **Pix dinâmico / Maquininhas (Mercado Pago Point, Stone, Cielo, Efí)** | **Alta via API cloud-to-terminal**, mas exige credenciais reais, conta PJ/homologação e webhook público. | Alto por provedor | Alto em produção | Proibido chamar API paga/real nesta entrega; cada PSP tem contrato próprio. | **Entra como interface `PaymentGateway`** com driver `manual`, driver `pix_static` e driver `webhook_sandbox` (fake completo nos testes) + documentação de como plugar Mercado Pago Point / Stone / Efí. |
| **WhatsApp (envio de recibo)** | **Altíssima via `wa.me` + link público do recibo.** Sem custo, sem API paga, sem risco de banimento. | Baixo | Altíssimo | Envio 100% automático exigiria WhatsApp Business API (paga). | **Entra completo** (link público do recibo com botão "Enviar no WhatsApp" formatado + driver `NotificationChannel`). |
| **E-mail (resumo de fechamento, recibo, recuperação de acesso)** | **Altíssima** (Laravel Mail: log/array em dev/testes, SMTP/Resend em produção). | Baixo | Alto | Depende de SMTP configurado no deploy. | **Entra completo** (resumo de fechamento para o dono + envio de recibo + recuperação de senha). |
| **Planilhas (importação/exportação CSV) e Contabilidade / MEI** | **Altíssima.** CSV UTF-8 com BOM para abrir direto no Excel; relatório mensal de receitas brutas + exportação completa da conta. | Baixo | Altíssimo | Modelo oficial da Receita separa por tipo de receita; deixar aviso claro para conferência com contador. | **Entra completo** (importar catálogo CSV, exportar vendas/caixa/estoque CSV/PDF, resumo mensal MEI opcional). |
| **Modo offline com fila de sincronização (PWA)** | **Alta** para venda rápida com catálogo em cache (IndexedDB + Service Worker + UUID de idempotência). | Médio | Muito alto (feira, quiosque, internet instável) | Estoque pode ficar defasado entre dispositivos offline; resolver marcando conflito na sincronização em vez de perder a venda. | **Entra na v0.1.0** (PWA instalável + cache de catálogo + fila local idempotente de vendas offline). |
| **ERPs e lojas virtuais (ex.: Bling API v3, Nuvemshop, WooCommerce)** | **Alta via API + Webhooks** (nosso sistema emite eventos assinados e expõe endpoints REST para sincronizar produtos/estoque/vendas). | Médio | Muito alto ("plugável em tudo") | Não chamar API real do Bling nesta versão. | **Entra completo o motor de integração** (API `/api/v1` + OpenAPI + tokens por escopo + Webhooks HMAC com retentativa, idempotência e log) + interface `ErpConnector` + guia de integração com Bling. |
| **Emissão Fiscal (NFC-e / SAT / NF-e)** | **Complexa** (exige certificado A1/A3, CSC, SEFAZ estadual, contingência). | Muito alto | Obrigatório apenas para não-MEI ou venda a CNPJ/solicitada | Fora do limite explícito desta versão. | **Fora da v0.1.0:** apenas interface `FiscalEmitter` (driver `none` / `fake`) + aviso claro no recibo ("Sem valor fiscal") + documentação do que falta. |

---

## 4. Top 10 priorizado do que entra na v0.1.0

1. **Abertura, movimentação e fechamento de caixa imutável:** fundo de troco, sangria, suprimento, conferência esperado × contado por forma de pagamento (com modo cego opcional), cálculo de diferença com justificativa obrigatória, relatório parcial (X) e fechamento travado (Z).
2. **Venda rápida (balcão desktop, tablet e celular):** busca instantânea, leitor de código de barras (USB HID + câmera `BarcodeDetector`), carrinho persistente, desconto em R$ ou %, pagamento misto com saldo restante ao vivo, cálculo de troco com atalhos de cédulas, cancelamento com motivo e operação 100% por teclado.
3. **Estoque simples com baixa atômica:** produtos, categorias, variação opcional, código de barras/SKU, controle de entrada/saída/ajuste/inventário, baixa automática com transação e lock na venda, estorno no cancelamento e alerta de estoque mínimo.
4. **Recibo simples multicanal:** geração em PDF (A4) e térmico (58 mm / 80 mm), numeração sequencial, via de reimpressão auditada, página pública limpa para o cliente final (sem login) e compartilhamento em 1 clique no WhatsApp — sempre com aviso "Documento sem valor fiscal".
5. **Pix BR Code estático nativo:** geração de QR Code SVG + Copia e Cola no padrão EMV QRCPS-MPM do Banco Central (CRC16 validado contra vetor oficial), ligado ao valor da venda e ao `txid`.
6. **Operação real com papéis, PIN rápido e auditoria:** papéis `dono`, `gerente` e `caixa` aplicados no backend (Policies/Gates), troca rápida de operador no balcão por PIN, auditoria imutável de ações sensíveis (cancelamento, sangria, ajuste de estoque, abertura/fechamento, reimpressão), TOTP opcional.
7. **Relatórios acionáveis e portabilidade total de dados:** visão do dia e por período, vendas por forma de pagamento, produtos mais vendidos, ticket médio, diferenças de caixa, estoque baixo, acompanhamento opcional do limite anual do MEI, importação de produtos por CSV, exportação CSV/PDF, backup/restore consistente (SQLite `VACUUM INTO`) e exclusão completa de conta/dados.
8. **Motor "Plugável em tudo" (`/api/v1` + Webhooks + OpenAPI):** API REST versionada documentada em OpenAPI 3.1 (arquivo + página interativa), tokens pessoais por escopo (`sales:read`, `sales:write`, `catalog:write`, `cash:read`, `webhooks:manage`), webhooks assinados com HMAC-SHA256, cabeçalho de idempotência, retentativas com backoff e painel de log/reprocessamento de entregas.
9. **Arquitetura de drivers/adaptadores desacoplados:** contratos estáveis em PHP/JS para Impressora (SO, PDF, ESC/POS bytes + kick de gaveta, Fake), Leitor (HID teclado, câmera), Pagamento (Manual, Pix estático, Provedor externo/Fake), Notificação (E-mail, WhatsApp link), Fiscal (ponto de extensão `FiscalEmitter`) e ERP/Bling (ponto de extensão `ErpConnector`).
10. **PWA + Modo offline para venda rápida:** instalável no celular/tablet, catálogo em cache local, fila offline com UUID de idempotência e sincronização automática com resolução transparente de conflitos.

---

## 5. Requisitos legais do caixa no Brasil (com fontes)

1. **Dispensa de nota fiscal para MEI vendendo a pessoa física (consumidor final):**
   - Pela **Resolução CGSN nº 140/2018, art. 106**, o MEI é dispensado de emitir documento fiscal nas vendas de mercadorias ou prestação de serviços para **consumidor final pessoa física**, **salvo se o cliente exigir** a nota fiscal.
   - Fontes: Secretaria da Fazenda de SP (`fazenda.sp.gov.br`), Sebrae (`sebrae.com.br`), Resolução CGSN nº 140/2018.
2. **Quando a emissão fiscal É obrigatória:**
   - Venda para **Pessoa Jurídica (CNPJ)** (NF-e modelo 55 ou NFS-e nacional), salvo se o destinatário emitir nota de entrada.
   - Quando o consumidor final pessoa física **solicitar** o documento fiscal.
   - Empresas fora do MEI (Simples Nacional ME/EPP, Lucro Presumido/Real) em venda no varejo precisam emitir **NFC-e (modelo 65)** ou o documento estadual vigente (em SP houve transição do SAT para NFC-e; MEI voluntário usa CRT 4).
3. **Recibo simples vs. documento fiscal:**
   - Um recibo simples / cupom não fiscal serve como comprovante comercial de pagamento, garantia e controle interno de caixa, mas **não substitui nota fiscal** e não acoberta transporte de mercadorias.
   - **Obrigação no produto:** exibir de forma legível em todo recibo (tela, PDF, térmico e página pública): *"Comprovante interno de venda — não é documento fiscal."*
4. **Controle interno e obrigações do MEI:**
   - Mesmo sem emitir nota para vendas a pessoa física, **100% da receita bruta** (dinheiro, Pix, cartão) entra no controle mensal e na Declaração Anual (DASN-SIMEI).
   - **Teto anual do MEI:** R$ 81.000,00 (proporcional a R$ 6.750,00/mês no ano de abertura; fonte: `gov.br/memp/pt-br/teto-do-mei`, conferido em dez/2026). Valores configuráveis no sistema para acompanhar eventuais mudanças legais (como projetos em tramitação).
   - **Relatório Mensal de Receitas Brutas:** deve ser preenchido até o dia 20 do mês seguinte (`gov.br/pt-br/servicos/baixar-relatorio-mensal-de-receitas-brutas`). O relatório do app ajuda a consolidar os números, com aviso para conferência junto ao contador.

---

## 6. Checklist de heurísticas de usabilidade (Nielsen + Laws of UX)

Aplicado a todas as telas antes de aprovar a v0.1.0:
- **Visibilidade do estado:** status do caixa (Aberto / Fechado), status da conexão (Online / Offline + pendentes na fila) e saldo restante do pagamento sempre visíveis.
- **Linguagem do usuário (sem jargão):** "Abrir caixa", "Retirar dinheiro (sangria)", "Colocar troco (suprimento)", "Fechar o dia", "Recibo" — nunca "Tenant", "Slug", "Dashboard", "Ledger" na interface do lojista (jargão técnico fica restrito à área de Integrações / API).
- **Lei de Fitts e alvos de toque:** botões de venda, pagamento e teclado numérico com altura mínima >= 44 px; botão principal "Cobrar" fixo e de alcance imediato.
- **Lei de Hick e divulgação progressiva:** venda rápida mostra só o essencial (busca, catálogo, sacola, cobrar); configurações de API, webhooks, drivers e permissões ficam agrupadas em *Integrações* e *Configurações*.
- **Prevenção de erros e desfazer:** não permite vender com caixa fechado (oferece abrir em 1 clique); não permite editar caixa já fechado; confirmação clara antes de cancelar venda ou apagar conta; atalhos de teclado visíveis com dica discreta.
- **Acessibilidade WCAG 2.2 AA:** contraste >= 4,5:1 em texto e >= 3:1 em controles/bordas; foco visível (`ring`); números sempre em `tabular-nums`; navegação completa por teclado do início ao fim de uma venda.
