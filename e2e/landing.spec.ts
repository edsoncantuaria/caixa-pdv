import { test, expect, type Page } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';

async function axeSerious(page: Page, label: string) {
    const results = await new AxeBuilder({ page })
        .withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'])
        .analyze();
    // Todas as violações contam na landing (não só sérias/críticas): ela é a vitrine pública
    expect(results.violations, `Violações axe em ${label}: ${JSON.stringify(results.violations, null, 2)}`).toEqual([]);
}

async function loadAllImages(page: Page) {
    await page.evaluate(async () => {
        const imgs = [...document.images];
        imgs.forEach((i) => { i.loading = 'eager'; });
        await Promise.all(imgs.map((i) => i.decode().catch(() => undefined)));
    });
}

for (const [name, url, h1] of [
    ['pt', '/', 'Passe a venda'],
    ['en', '/en', 'Ring up the sale'],
] as const) {
    for (const scheme of ['light', 'dark'] as const) {
        test(`landing ${name} ${scheme}: axe limpo, imagens ok, sem credencial na tela`, async ({ browser }) => {
            const ctx = await browser.newContext({ colorScheme: scheme, viewport: { width: 1440, height: 900 } });
            const page = await ctx.newPage();
            await page.goto(url);
            await expect(page.getByRole('heading', { level: 1 })).toContainText(h1);
            await loadAllImages(page);
            await axeSerious(page, `${name}/${scheme}`);

            const broken = await page.evaluate(() => [...document.images].filter((i) => !i.naturalWidth).map((i) => i.src));
            expect(broken).toEqual([]);

            const body = await page.locator('body').innerText();
            expect(body).not.toContain('SenhaForte');
            expect(body).not.toContain('@exemplo.test');
            await ctx.close();
        });
    }
}

for (const width of [360, 768, 1440]) {
    test(`landing sem rolagem horizontal em ${width}px (pt e en)`, async ({ browser }) => {
        const ctx = await browser.newContext({ viewport: { width, height: 800 } });
        const page = await ctx.newPage();
        for (const url of ['/', '/en']) {
            await page.goto(url);
            await loadAllImages(page);
            const { sw, cw } = await page.evaluate(() => ({ sw: document.documentElement.scrollWidth, cw: document.documentElement.clientWidth }));
            expect(sw, `${url} em ${width}px`).toBeLessThanOrEqual(cw);
        }
        await ctx.close();
    });
}

test('landing: troca de idioma, índice da fita e alternância de tema', async ({ page }) => {
    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto('/');
    await page.getByRole('link', { name: 'English version' }).first().click();
    await expect(page).toHaveURL(/\/en$/);
    await expect(page.locator('html')).toHaveAttribute('lang', 'en');
    await page.getByRole('link', { name: 'versão em português' }).first().click();
    await expect(page.locator('html')).toHaveAttribute('lang', 'pt-BR');

    // O índice marca a seção visível
    const nav = page.getByRole('navigation', { name: 'Seções da página' });
    await expect(nav.locator('a[aria-current="location"]')).toContainText('Vende');
    await page.locator('#fecha').scrollIntoViewIfNeeded();
    await page.evaluate(() => document.querySelector('#fecha')!.scrollIntoView());
    await expect(nav.locator('a[aria-current="location"]')).toContainText('Fecha');

    // Tema: alterna a classe .dark na raiz
    const before = await page.evaluate(() => document.documentElement.classList.contains('dark'));
    await page.getByRole('button', { name: 'Alternar tema claro e escuro' }).first().click();
    const after = await page.evaluate(() => document.documentElement.classList.contains('dark'));
    expect(after).toBe(!before);
});

test('landing: foco visível no teclado e atalho para o conteúdo', async ({ page }) => {
    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto('/');
    await page.keyboard.press('Tab');
    const skip = page.getByRole('link', { name: 'Ir para o conteúdo' });
    await expect(skip).toBeFocused();
    await expect(skip).toBeVisible();
    for (let i = 0; i < 4; i++) await page.keyboard.press('Tab');
    const outline = await page.evaluate(() => getComputedStyle(document.activeElement!).outlineStyle);
    expect(outline).not.toBe('none');
});
