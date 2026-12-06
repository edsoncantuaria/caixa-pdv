# Deploy (VPS edsondev)

1. Copie `.env.example` para `/opt/vitrines/pos/.env` (`chmod 600`) com `APP_KEY` gerado (`php artisan key:generate --show`), `APP_URL=https://pos.edsondev.com.br` e `APP_ENV=production`.
2. Garanta a rede externa: `docker network create vitrines-edge` (se ainda não existir).
3. Suba o serviço: `docker compose -f deploy/docker-compose.yml up -d --build`.
4. Aponte `pos.edsondev.com.br` para `http://pos-app:3000` no ingress do `cloudflared` (ver `cloudflared.ingress.example.yml`).
5. Verifique `GET /health` retornando `{"status":"ok","db":"ok","version":"0.2.0"}`.
