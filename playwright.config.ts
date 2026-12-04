import { defineConfig } from '@playwright/test';

export default defineConfig({
    testDir: './e2e',
    timeout: 45_000,
    retries: 0,
    use: {
        baseURL: 'http://127.0.0.1:18011',
        channel: 'chrome',
        headless: true,
        locale: 'pt-BR',
        timezoneId: 'America/Sao_Paulo',
    },
    webServer: {
        command: 'php artisan migrate:fresh --seed --seeder=DemoStoreSeeder && php artisan serve --host=127.0.0.1 --port=18011',
        url: 'http://127.0.0.1:18011/health',
        reuseExistingServer: false,
        timeout: 60_000,
    },
});
