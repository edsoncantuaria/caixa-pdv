# Política de segurança

## Versões suportadas

O suporte de segurança é avaliado sobre o branch `main` e a última versão publicada. Antes de reportar, confirme se o problema ainda ocorre nessa base e inclua a versão/commit testado.

## Como reportar uma vulnerabilidade

**Não abra issue pública para suspeita de vulnerabilidade.** Envie e-mail para [edsoncantuaria@outlook.com](mailto:edsoncantuaria@outlook.com) com:

- versão/commit, sistema operacional e forma de instalação;
- impacto de segurança que você acredita existir;
- passos mínimos de reprodução e pré-condições;
- logs/capturas sem segredos, tokens ou dados pessoais;
- mitigação temporária, se houver.

Não acesse dados de terceiros e não envie credenciais reais. Se o relatório precisar de canal mais protegido, indique isso no primeiro contato.

## Divulgação coordenada

Mantenha o relatório privado enquanto ele é avaliado e combine o momento da divulgação pública. Não há SLA público de resposta/correção, mas os relatos serão tratados com prioridade.

## Escopo e limites

Em escopo: código da aplicação, autenticação/autorização, API/tokens, webhooks, upload/parse de XML, backup/exportação e configuração de deploy deste repositório.

Este projeto é um PDV self-hosted: executa no servidor do operador e processa dados inseridos por ele. Um comportamento pedido explicitamente pelo operador não é, por si só, vulnerabilidade; exposição não intencional de dados, bypass de autorização, CSRF, injeção, SSRF, vazamento de segredo ou corrupção de integridade são.

O recibo gerado é comprovante interno de venda — **não é documento fiscal**.
