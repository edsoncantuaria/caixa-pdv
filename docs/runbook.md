# Runbook de operação e produção

## 1. Subir localmente (desenvolvimento)
```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
# Opcional: popular dados fictícios de exemplo
php artisan db:seed --class=DemoStoreSeeder
npm install && npm run tokens && npm run build
php artisan serve
```

## 2. Variáveis de ambiente obrigatórias em produção
| Variável | Descrição |
|---|---|
| `APP_KEY` | Chave AES-256 gerada por `php artisan key:generate --show` (nunca commitar) |
| `APP_ENV` / `APP_DEBUG` | `production` / `false` |
| `APP_URL` | Ex.: `https://pos.edsondev.com.br` |
| `DB_CONNECTION` / `DB_DATABASE` | `sqlite` + `/data/database.sqlite` (ou `pgsql`/`mysql` com host/user/pass) |
| `MAIL_MAILER` / `MAIL_*` | `smtp` em produção (ou `log` para ambientes sem SMTP) |
| `POS_SEED_DEMO` | `false` em produção real (`true` apenas em ambiente de demonstração) |

## 3. Subir em produção (Docker dentro de 192 MB)
```bash
docker network create vitrines-edge 2>/dev/null || true
docker compose -f deploy/docker-compose.yml up -d --build
```
Verificar saúde: `GET /health` deve responder `200` com `{"status":"ok","db":"ok","version":"0.1.0"}`.

## 4. Backup e restore consistente (SQLite)
- **Pela interface:** *Configurações → Baixar backup SQLite* (usa `VACUUM INTO`, seguro mesmo com o app em uso) ou *Exportar tudo (JSON)*.
- **Via terminal:**
```bash
docker exec pos-app php -r '
  $pdo = new PDO("sqlite:/data/database.sqlite");
  $pdo->exec("VACUUM INTO \"/data/backup-" . date("Ymd-His") . ".sqlite\"");
'
```
- **Restore:** pare o container (`docker compose -f deploy/docker-compose.yml stop`), substitua `/data/database.sqlite` pelo arquivo de backup (removendo eventuais `-wal`/`-shm` antigos) e suba novamente (`up -d`).

## 5. Atualizar versão
1. Faça backup do `/data/database.sqlite`.
2. Baixe a nova tag (`git checkout vX.Y.Z`).
3. Reconstrua e suba: `docker compose -f deploy/docker-compose.yml up -d --build` (o `entrypoint.sh` aplica `php artisan migrate --force`).
4. Conferir `/health` e os logs (`docker logs --tail 50 pos-app`).

## 6. Rotacionar segredos
- **Tokens de API:** revogue o token antigo em `/integracoes` e gere um novo; atualize o consumidor externo.
- **Segredo de Webhook:** cadastre o novo webhook com novo `secret`, atualize a verificação HMAC no destino e remova o antigo.
- **`APP_KEY`:** rotacionar `APP_KEY` invalida sessões ativas e exige recadastrar segredos criptografados (`totp_secret` e `webhooks.secret`).

## 7. Resposta a falhas comuns
- **`/health` retorna 503:** verificar permissão de escrita no volume `/data` e espaço em disco (`df -h`).
- **Webhooks em status `failed`:** checar URL/TLS do destino na tabela de entregas em `/integracoes` e clicar em **Reenviar**; rodar `php artisan queue:work` se a fila estiver em `database`.
- **Container reiniciando por OOM:** verificar `docker stats pos-app` e logs; reduzir concorrência de workers ou aumentar `mem_limit` se migrar para VPS maior.
