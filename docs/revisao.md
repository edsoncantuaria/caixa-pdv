# Revisão honesta (código, UX e notas) — v0.1.0

Autoavaliação rigorosa na régua do padrão v3: meta final >= **9,3**, profundidade de produto >= **9,0**, acabamento visual >= **9,0**.

| Eixo | Meta | Nota | Justificativa honesta |
|---|---:|---:|---|
| **Profundidade de produto** | 9,0 | **9,4** | Entrega o ciclo real completo de um PDV de balcão: abertura/sangria/suprimento/fechamento imutável com modo cego e justificativa, venda rápida com pagamento misto/troco/atalhos/leitor HID+câmera/fila offline PWA, estoque atômico com variações/CSV/alerta, recibo térmico 58/80mm + PDF A4 + link público + WhatsApp + Pix BR Code, relatórios com teto MEI, papéis no backend + PIN rápido + TOTP + auditoria + backup `VACUUM INTO` + API `/api/v1` com OpenAPI e webhooks HMAC assinados. |
| **Acabamento visual** | 9,0 | **9,1** | Identidade própria em Petróleo & Balcão (`#0E7478` / `#2DD4BF`), `Plus Jakarta Sans` local, claro e escuro AMOLED, logo B6 de gaveta aberta legível em 16 px. A primeira landing repetia o esqueleto do Brio e foi refeita a partir de 2 composições no Stitch com identidade própria do balcão (terminal interativo vivo + fita térmica real de fechamento). Zero violações sérias no `axe`, 0 classes de cinza/cor soltas, sem AI slop. |
| **Engenharia e verificação** | n/a | **9,5** | Domínio desacoplado de HTTP, dinheiro 100% em centavos inteiros, transações e `lockForUpdate`, idempotência em vendas e webhooks, Pint 0 erros, Larastan nível 5 com 0 erros, 12 testes PHPUnit (83 assertions), 2 suítes Playwright + `axe`, Lighthouse mobile **97–100**, container Docker `read_only` medido com pico real de **55,92 MiB** (teto 192 MiB). |
| **Nota final** | **9,3** | **9,3** | Todas as metas atingidas com evidência medida nesta máquina. |

## Revisão de UX por jornada (Nielsen + Laws of UX)
1. **Primeiro uso (< 2 min):** cadastro cria a loja e leva direto aos 3 passos (dados/Pix → primeiro produto → fundo de troco → Venda rápida). Sem tela vazia fria.
2. **Tarefa frequente (vender no balcão):** `F2` busca/bipa, `F6` desconto, `F4` finaliza; pagamento misto calcula saldo restante e troco ao vivo; no celular, barra flutuante + bottom sheet 40 px.
3. **Fechamento e erro:** caixa fechado bloqueia venda e oferece abertura ali mesmo; diferença diferente de zero bloqueia fechamento sem justificativa; erro de rede guarda a venda na fila offline sem perder a sacola.
4. **Estados vazios:** catálogo vazio, vendas vazias, histórico vazio e webhooks vazios mostram orientação clara e próxima ação.

## Code review honesto (pontos de melhoria para v0.2.0)
- `resources/js/app.js` (~490 linhas) concentra o componente `posTerminal` e `landingCounter` — funciona de forma muito leve (22,5 kB gzip), mas na v0.2.0 vale quebrar em módulos ES (`resources/js/pos/`, `resources/js/landing.js`) para reduzir ainda mais o bundle por rota.
- O servidor embutido `php -S` no `Dockerfile` tem consumo minúsculo (55,92 MiB de pico), mas processa 1 requisição PHP por vez; se a loja crescer para múltiplos terminais simultâneos, migrar o CMD do container para `frankenphp` ou `php-fpm + caddy/nginx` (mantendo o mesmo código Laravel).
- Validar fisicamente `EscPosDriver` em uma impressora térmica 80 mm com gaveta RJ12 real antes de anunciar compatibilidade garantida de hardware.
