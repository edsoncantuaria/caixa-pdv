# Contribuindo com o Point Of Sale (P.O.S.)

Obrigado por contribuir. Este guia leva do clone até um pull request sem precisar perguntar nada.

**Idioma:** código, docs e commits em inglês ou português (consistente no arquivo). Issues e PRs em português ou inglês.

## Antes de codar

- Para mudança grande, abra uma issue descrevendo o problema antes.
- Mudanças pequenas e focadas são mais fáceis de revisar.

## Configuração

Requisitos: PHP 8.3+ (`pdo_sqlite`, `mbstring`, `dom`, `xml`), Composer 2, Node 20+.

```sh
git clone <este-repositorio>
cd caixa-pdv
composer setup
```

`composer setup` instala dependências PHP/JS, cria `.env`, gera a chave, roda migrations e faz o build.

## Rodar

```sh
php artisan serve          # app em http://localhost:8000
npm run dev                # Vite em modo watch (em outro terminal)
```

Login de demonstração (após `php artisan db:seed --class=DemoStoreSeeder`): `dono@exemplo.test` / `SenhaForte123!` (PINs `1234`, `2345`, `3456`). Credencial apenas para ambiente local de exemplo.

## Verificar (o mesmo gate do CI)

```sh
composer check             # Pint (estilo) + PHPStan/Larastan + PHPUnit
npm run test:e2e           # Playwright (sobe servidor isolado na porta 18011)
npm run check              # gate completo (tokens/copy + build + composer check + e2e)
npm run screenshots        # regenera capturas em docs/screenshots/ e docs/assets/
```

Rode `composer check` antes de abrir o PR. Se tocar no front/E2E, rode também `npm run test:e2e`.

## Regras

- Dinheiro em centavos inteiros (`*_cents`). Nunca float para valor monetário.
- Validação no servidor (Form Request) é a autoridade; validação no cliente é conveniência.
- Controller fino: validação em Form Request, regra em `app/Domain/` ou Service, autorização por Policy/Gate.
- Sem segredo no código, sem `.env` real commitado, sem arquivo gerado versionado por engano.
- Teste positivo, negativo e de borda para cada validação/regra de negócio nova.

## Pull requests

- Branch curta a partir de `main`.
- Commits pequenos e descritivos.
- Descreva o que mudou, como testar e anexe captura quando houver mudança visual.
- CI precisa passar.
