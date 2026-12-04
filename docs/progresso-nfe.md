# Progresso: entrada de mercadoria por XML de NF-e

## Entregue

- Domínio `App\Domain\Nfe\`: `NfeParser`, `NfeValidator`, `NfeValidationReport` e DTOs imutáveis (`Nfe`, `NfeParty`, `NfeItem`, `NfeTotals`).
- Parser lê NF-e (modelo 55) e NFC-e (modelo 65), com ou sem envelope `nfeProc`, namespace `http://www.portalfiscal.inf.br/nfe`.
- Segurança do parser: `LIBXML_NONET`, sem DOCTYPE/entidades externas, limite de 1 MB, erros claros em português (sem 500).
- Extração: ide (nNF, série, mod, dhEmi/dEmi, natOp), emitente, destinatário, itens (cProd, cEAN/cEANTrib com `SEM GTIN` tratado como ausente, xProd, NCM, CFOP, uCom, qCom, vUnCom, vProd, vDesc), totais (vProd, vDesc, vFrete, vICMS, vST, vIPI, vNF), protocolo (chNFe, nProt) e chave de acesso (Id da infNFe sem prefixo `NFe`).
- Validação: chave com 44 dígitos e DV módulo 11; aviso para soma dos itens divergente do total; aviso para quantidade fracionada; aviso para destinatário diferente do documento da loja (não bloqueia).
- Fluxo web (autenticado, `manage-catalog`, escopo por loja): upload/cola XML, prévia na sessão (sem guardar arquivo), aplicação com transação e modal de confirmação, histórico de notas importadas.
- Aplicação: vincula por código de barras, depois SKU, depois nome normalizado; cria produto novo (preço de venda obrigatório) ou soma em produto existente; atualiza `cost_cents`; registra movimentação `in` no `StockService` com motivo `NF-e nº N série S (chave …últimos 8)`; registra auditoria `nfe.imported`.
- Idempotência: índice único `(store_id, access_key)` em `nfe_imports`; segunda importação da mesma chave na mesma loja é bloqueada com mensagem clara.
- Fixtures sintéticas em `database/fixtures/nfe/` (`nfe-exemplo.xml`, `nfce-exemplo.xml`, `nfe-invalida.xml`) com chaves de 44 dígitos e DV calculado. Procedência: dados sintéticos, sem nota fiscal real.
- UI: botão "Entrada por NF-e" no Estoque; telas de envio, prévia e histórico no padrão visual do sistema; tabela com rolagem no contêiner; modal do sistema (sem `confirm()` nativo); avisos com `aria-live`.

## Testes executados (reais)

- `php artisan test --compact` (após correções): 49 testes, 264 asserções, PASS.
- `vendor/bin/pint --test` / `vendor/bin/pint`: PASS após correção automática de estilo.
- `vendor/bin/phpstan analyse --memory-limit=512M`: PASS (0 erros).
- `npx playwright test` (config do projeto, banco isolado `database/e2e.sqlite`): 5 testes, 5 passed (43.3s). Inclui 3 testes existentes + 2 novos de NF-e.

## Arquivos principais

- `app/Domain/Nfe/NfeParser.php`
- `app/Domain/Nfe/NfeValidator.php`
- `app/Domain/Nfe/NfeValidationReport.php`
- `app/Domain/Nfe/Nfe.php`, `NfeItem.php`, `NfeParty.php`, `NfeTotals.php`
- `app/Http/Controllers/NfeImportController.php`
- `app/Models/NfeImport.php`
- `database/migrations/2026_12_04_000002_create_nfe_imports_table.php`
- `resources/views/nfe/create.blade.php`
- `resources/views/nfe/preview.blade.php`
- `resources/views/nfe/history.blade.php`
- `database/fixtures/nfe/*.xml`
- `tests/Unit/NfeParserTest.php`
- `tests/Feature/NfeImportTest.php`
- `e2e/pos.spec.ts` (2 testes novos)

## Limites / pendências

- Leitura local do XML apenas; não valida assinatura digital e não consulta SEFAZ.
- Estoque do POS é por unidade inteira; quantidade fracionada é avisada e arredondada na confirmação.
- Não emite NF-e/NFC-e.
- Não há captura de tela nova automatizada dedicada à NF-e além das capturas já geradas pelo e2e existente (as capturas geradas pelo e2e não foram incluídas no commit).

## Observações de execução

- E2E rodado somente pelo Playwright com a config do projeto (`database/e2e.sqlite`, `migrate:fresh --seed` isolado). O arquivo `database/e2e.sqlite` corrompido foi recriado antes da primeira execução do e2e; o banco de desenvolvimento não foi usado pelo e2e.
- Não foram incluídos `docs/screenshots`/`public/landing` gerados pelo e2e, nem `.claude/`, nem `docs/rascunhos/`.
