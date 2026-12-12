import { defineConfig } from '@playwright/test';

const browser = process.env.PLAYWRIGHT_BROWSER === 'chromium'
    ? { browserName: 'chromium' as const }
    : { channel: 'chrome' as const };

export default defineConfig({
    testDir: './e2e',
    timeout: 45_000,
    retries: 0,
    workers: 1, // banco E2E único: specs em série
    use: {
        baseURL: 'http://127.0.0.1:18011',
        ...browser,
        headless: true,
        locale: 'pt-BR',
        timezoneId: 'America/Sao_Paulo',
        colorScheme: 'dark',
    },
    webServer: {
        command: 'rm -f database/e2e.sqlite database/e2e.sqlite-wal database/e2e.sqlite-shm && touch database/e2e.sqlite && php artisan migrate:fresh --seed --seeder=DemoStoreSeeder --force && php artisan serve --host=127.0.0.1 --port=18011',
        url: 'http://127.0.0.1:18011/health',
        reuseExistingServer: false,
        // Banco isolado: migrate:fresh nunca encosta no banco de desenvolvimento.
        env: { APP_ENV: 'testing', DB_CONNECTION: 'sqlite', DB_DATABASE: 'database/e2e.sqlite' },
        timeout: 60_000,
    },
});
